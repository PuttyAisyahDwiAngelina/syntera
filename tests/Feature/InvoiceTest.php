<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\Peran;
use App\Exceptions\AturanBisnisException;
use App\Models\Invoice;
use App\Models\Kegiatan;
use App\Models\Pengeluaran;
use App\Models\User;
use App\Models\Vendor;
use App\Services\InvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private function pengeluaran(Kegiatan $kegiatan, Vendor $vendor, User $cabang, int $total = 2000000): Pengeluaran
    {
        return Pengeluaran::create([
            'id_kegiatan' => $kegiatan->id_kegiatan,
            'id_vendor' => $vendor->id_vendor,
            'id_user' => $cabang->id_user,
            'tgl_bayar' => '2026-11-10',
            'total_pengeluaran' => $total,
            'deskripsi' => 'Cetak',
        ]);
    }

    private function data(Pengeluaran $p, array $override = []): array
    {
        return array_merge([
            'id_pengeluaran' => $p->id_pengeluaran,
            'no_invoice' => 'INV-2026-0045',
            'tgl_invoice' => '2026-11-10',
            'total_invoice' => $p->total_pengeluaran,
            'dikonfirmasi_pengguna' => true,
        ], $override);
    }

    public function test_invoice_dengan_total_berbeda_ditandai_tidak_valid(): void // KF-024, AB-07
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $p = $this->pengeluaran($this->kegiatan(), $this->vendor(), $cabang);

        $invoice = app(InvoiceService::class)->simpan($cabang, $this->data($p, ['total_invoice' => 2300000]));

        $this->assertSame(InvoiceStatus::TidakValid, $invoice->status_verifikasi);
        $this->assertStringContainsString('tidak cocok dengan nilai pengeluaran', $invoice->alasan_tidak_valid);
    }

    public function test_invoice_sesuai_dinyatakan_valid_dan_pengeluaran_ditandai(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $p = $this->pengeluaran($this->kegiatan(), $this->vendor(), $cabang);

        $invoice = app(InvoiceService::class)->simpan($cabang, $this->data($p));

        $this->assertSame(InvoiceStatus::Valid, $invoice->status_verifikasi);
        $this->assertTrue($p->fresh()->invoice_diterima);
    }

    public function test_tanggal_invoice_di_luar_rentang_kegiatan_tidak_valid(): void // AB-06
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $p = $this->pengeluaran($this->kegiatan(), $this->vendor(), $cabang);

        $invoice = app(InvoiceService::class)->simpan($cabang, $this->data($p, ['tgl_invoice' => '2026-12-31']));

        $this->assertSame(InvoiceStatus::TidakValid, $invoice->status_verifikasi);
        $this->assertStringContainsString('di luar rentang', $invoice->alasan_tidak_valid);
    }

    public function test_nomor_invoice_sama_dari_vendor_sama_ditolak(): void // KF-024, AB-05
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan();
        $vendor = $this->vendor();
        $service = app(InvoiceService::class);

        $service->simpan($cabang, $this->data($this->pengeluaran($kegiatan, $vendor, $cabang)));

        try {
            // Huruf kecil dan spasi berlebih dinormalisasi sehingga tetap terdeteksi sebagai nomor yang sama.
            $service->simpan($cabang, $this->data($this->pengeluaran($kegiatan, $vendor, $cabang), ['no_invoice' => '  inv-2026-0045 ']));
            $this->fail('Seharusnya ditolak sebagai duplikat.');
        } catch (AturanBisnisException $e) {
            $this->assertSame('AB-05', $e->kode);
        }

        $this->assertSame(1, Invoice::count());
    }

    public function test_nomor_sama_dari_vendor_berbeda_diterima(): void // AB-05 hanya per vendor
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan();
        $service = app(InvoiceService::class);

        $service->simpan($cabang, $this->data($this->pengeluaran($kegiatan, $this->vendor('Vendor A'), $cabang)));
        $service->simpan($cabang, $this->data($this->pengeluaran($kegiatan, $this->vendor('Vendor B'), $cabang)));

        $this->assertSame(2, Invoice::count());
    }

    public function test_invoice_tanpa_konfirmasi_pengguna_ditolak(): void // AK-04
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $p = $this->pengeluaran($this->kegiatan(), $this->vendor(), $cabang);

        $this->expectException(AturanBisnisException::class);
        app(InvoiceService::class)->simpan($cabang, $this->data($p, ['dikonfirmasi_pengguna' => false]));
    }

    public function test_endpoint_verifikasi_tidak_menyimpan_dan_melaporkan_pelanggaran(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $p = $this->pengeluaran($this->kegiatan(), $this->vendor(), $cabang);

        $this->actingAs($cabang)
            ->postJson(route('invoice.verifikasi'), $this->data($p, ['total_invoice' => 2300000]))
            ->assertOk()
            ->assertJsonPath('valid', false)
            ->assertJsonPath('total_cocok', false)
            ->assertJsonPath('duplikat', false);

        $this->assertSame(0, Invoice::count());
    }

    public function test_endpoint_menyimpan_invoice_beserta_berkas(): void
    {
        Storage::fake('local');
        $cabang = $this->pengguna(Peran::Cabang);
        $p = $this->pengeluaran($this->kegiatan(), $this->vendor(), $cabang);

        $this->actingAs($cabang)
            ->post(route('invoice.store'), $this->data($p, ['dikonfirmasi_pengguna' => '1', 'berkas' => UploadedFile::fake()->image('invoice.jpg')]), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.status_verifikasi', 'valid');

        Storage::disk('local')->assertExists(Invoice::first()->path_file);
    }

    public function test_endpoint_menolak_invoice_tanpa_berkas(): void // invoice wajib diunggah dulu, tidak boleh isian manual saja
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $p = $this->pengeluaran($this->kegiatan(), $this->vendor(), $cabang);

        $this->actingAs($cabang)
            ->postJson(route('invoice.store'), $this->data($p, ['dikonfirmasi_pengguna' => '1']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('berkas');

        $this->assertSame(0, Invoice::count());
    }

    public function test_endpoint_menolak_invoice_tanpa_konfirmasi(): void // AK-04 di Form Request
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $p = $this->pengeluaran($this->kegiatan(), $this->vendor(), $cabang);

        $this->actingAs($cabang)
            ->postJson(route('invoice.store'), collect($this->data($p))->except('dikonfirmasi_pengguna')->all())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('dikonfirmasi_pengguna');
    }

    // ---- Invoice tidak valid dapat diinput ulang; invoice vendor/kegiatan lain ditolak ----

    public function test_pengeluaran_dengan_invoice_tidak_valid_tetap_muncul_sampai_invoicenya_valid(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $p = $this->pengeluaran($this->kegiatan(), $this->vendor(), $cabang);

        app(InvoiceService::class)->simpan($cabang, $this->data($p, ['total_invoice' => 2300000]));
        $this->assertTrue(Pengeluaran::belumBerinvoice()->whereKey($p->id_pengeluaran)->exists());

        app(InvoiceService::class)->simpan($cabang, $this->data($p));
        $this->assertFalse(Pengeluaran::belumBerinvoice()->whereKey($p->id_pengeluaran)->exists());
    }

    public function test_input_ulang_menggantikan_invoice_tidak_valid_tanpa_duplikat_dan_nomor_sama_boleh(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $p = $this->pengeluaran($this->kegiatan(), $this->vendor(), $cabang);
        $layanan = app(InvoiceService::class);

        $awal = $layanan->simpan($cabang, $this->data($p, ['total_invoice' => 2300000]));
        $ulang = $layanan->simpan($cabang, $this->data($p)); // nomor invoice sama, total dibetulkan

        $this->assertSame($awal->id_invoice, $ulang->id_invoice);
        $this->assertSame(1, Invoice::count());
        $this->assertSame(InvoiceStatus::Valid, $ulang->status_verifikasi);
    }

    public function test_pengeluaran_dengan_invoice_valid_tidak_dapat_diinput_ulang(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $p = $this->pengeluaran($this->kegiatan(), $this->vendor(), $cabang);
        $layanan = app(InvoiceService::class);
        $layanan->simpan($cabang, $this->data($p));

        $this->expectException(AturanBisnisException::class);
        $layanan->simpan($cabang, $this->data($p, ['no_invoice' => 'INV-BARU']));
    }

    public function test_invoice_milik_vendor_lain_ditolak_berdasarkan_teks_ocr(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $p = $this->pengeluaran($this->kegiatan(), $this->vendor('CV Cetak Jaya'), $cabang);
        $teks = "Katering Sehat Boga
INVOICE
Kegiatan: Workshop Fotografi Produk
Total Invoice Rp2.000.000";

        $this->actingAs($cabang)
            ->postJson(route('invoice.verifikasi'), $this->data($p, ['teks_ocr' => $teks]))
            ->assertOk()
            ->assertJsonPath('vendor_cocok', false)
            ->assertJsonPath('dapat_disimpan', false)
            ->assertJsonPath('valid', false);

        try {
            app(InvoiceService::class)->simpan($cabang, $this->data($p, ['teks_ocr' => $teks]));
            $this->fail('Invoice vendor lain seharusnya ditolak.');
        } catch (AturanBisnisException $e) {
            $this->assertStringContainsString('vendor', $e->getMessage());
        }

        $this->assertSame(0, Invoice::count());
    }

    public function test_kegiatan_pada_invoice_yang_berbeda_ditolak(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $p = $this->pengeluaran($this->kegiatan(['nama_kegiatan' => 'Pelatihan Public Speaking']), $this->vendor('CV Cetak Jaya'), $cabang);
        $teks = "CV Cetak Jaya
Kegiatan: Workshop Fotografi Produk
Total Invoice Rp2.000.000";

        $this->actingAs($cabang)
            ->postJson(route('invoice.verifikasi'), $this->data($p, ['teks_ocr' => $teks]))
            ->assertOk()
            ->assertJsonPath('vendor_cocok', true)
            ->assertJsonPath('kegiatan_cocok', false)
            ->assertJsonPath('dapat_disimpan', false);
    }

    public function test_invoice_dengan_vendor_dan_kegiatan_yang_sesuai_diterima_walau_ocr_kurang_sempurna(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $p = $this->pengeluaran($this->kegiatan(['nama_kegiatan' => 'Workshop Fotografi Produk']), $this->vendor('Katering Sehat Boga'), $cabang);
        $teks = "KATERING SEHAT B0GA
Kegiatan: Workshop Fotografi Produk
Total Invoice Rp2.000.000";

        $this->actingAs($cabang)
            ->postJson(route('invoice.verifikasi'), $this->data($p, ['teks_ocr' => $teks]))
            ->assertOk()
            ->assertJsonPath('vendor_cocok', true)
            ->assertJsonPath('kegiatan_cocok', true)
            ->assertJsonPath('dapat_disimpan', true);
    }

    public function test_tanpa_teks_ocr_kecocokan_tidak_diperiksa(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $p = $this->pengeluaran($this->kegiatan(), $this->vendor(), $cabang);

        $this->actingAs($cabang)
            ->postJson(route('invoice.verifikasi'), $this->data($p))
            ->assertOk()
            ->assertJsonPath('vendor_cocok', null)
            ->assertJsonPath('dapat_disimpan', true);
    }

    public function test_setelah_invoice_tersimpan_pesan_sukses_ditampilkan_di_halaman_pencatatan_pengeluaran(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $p = $this->pengeluaran($this->kegiatan(), $this->vendor(), $cabang);

        $this->actingAs($cabang)
            ->post(route('invoice.store'), $this->data($p, ['dikonfirmasi_pengguna' => '1', 'berkas' => UploadedFile::fake()->image('invoice.jpg')]), ['Accept' => 'application/json'])
            ->assertCreated();

        // Klien kemudian membuka Pencatatan Pengeluaran; flash sukses ikut terbawa ke halaman itu.
        $this->get(route('pengeluaran.catat'))->assertOk()->assertSee('Invoice tersimpan dan valid.');
    }
}
