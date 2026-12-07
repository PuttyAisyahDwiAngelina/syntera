<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Exceptions\AturanBisnisException;
use App\Livewire\Laporan\Halaman;
use App\Livewire\Pengeluaran\Catat;
use App\Models\JejakAudit;
use App\Models\Pengeluaran;
use App\Models\RealisasiRab;
use App\Services\InvoiceService;
use App\Services\PengeluaranService;
use App\Services\RabService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class PerbaikanUiTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private function rabDenganCatatan(): array
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $utama = $this->pengguna(Peran::Utama);
        $service = app(RabService::class);
        $kegiatan = $this->kegiatan();
        $rincian = [$this->baris($this->kategori(), 'Konsumsi', 1, 1000000)];

        $v1 = $service->buat($cabang, $kegiatan->id_kegiatan, $rincian);
        $service->ajukan($cabang, $v1);
        $service->putuskan($utama, $v1, 'kembalikan', 'Mohon sesuaikan harga.');

        return [$cabang, $utama, $v1->fresh()];
    }

    // ---- Tata letak detail RAB ----

    public function test_detail_rab_menampilkan_catatan_dan_riwayat_di_atas_rincian_selebar_halaman(): void
    {
        [$cabang, , $v1] = $this->rabDenganCatatan();

        $this->actingAs($cabang)->get(route('rab.detail', $v1))
            ->assertOk()
            ->assertSeeInOrder(['Catatan dari Utama', 'Riwayat Versi', 'Rincian Pos Anggaran'])
            ->assertSeeInOrder(['Kategori', 'Uraian', 'Kuantitas', 'Harga Satuan', 'Subtotal', 'Total RAB'])
            ->assertSee('Mohon sesuaikan harga.');
    }

    public function test_keputusan_utama_berada_di_baris_atas_sebelum_rincian(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $utama = $this->pengguna(Peran::Utama);
        $service = app(RabService::class);
        $rab = $service->buat($cabang, $this->kegiatan()->id_kegiatan, [$this->baris($this->kategori(), 'Konsumsi', 1, 1000000)]);
        $service->ajukan($cabang, $rab);

        $this->actingAs($utama)->get(route('rab.detail', $rab))
            ->assertSeeInOrder(['Riwayat Versi', 'Keputusan Utama', 'Rincian Pos Anggaran']);
    }

    // ---- Kategori anggaran ----

    public function test_tabel_kategori_tidak_memiliki_kolom_dipakai_di_rab(): void
    {
        $this->kategori('KON', 'Konsumsi');

        $this->actingAs($this->pengguna(Peran::Cabang))->get(route('master.kategori'))
            ->assertOk()->assertSee('Akun beban')->assertDontSee('Dipakai di RAB');
    }

    // ---- Laporan: ikon unduh ----

    public function test_ikon_unduh_laporan_panahnya_ke_atas(): void
    {
        Livewire::actingAs($this->pengguna(Peran::Utama))->test(Halaman::class)
            ->assertDontSee('rotate-180');
    }

    // ---- Alur invoice <-> pencatatan pengeluaran ----

    public function test_atur_ulang_pada_invoice_mengosongkan_isian_dan_ada_tautan_kembali(): void
    {
        $this->actingAs($this->pengguna(Peran::Cabang))->get(route('invoice.input'))
            ->assertOk()
            ->assertSee('Atur ulang')
            ->assertSee('@click="aturUlang()"', false)
            ->assertSee('Kembali ke Pencatatan Pengeluaran')
            ->assertSee(':href="urlCatat"', false)
            ->assertDontSee('urlUbah', false)
            ->assertSee('pengeluaran\/catat', false);
    }

    private function siapkanKegiatanDenganRab(): array
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan();
        $this->rabDisetujui($kegiatan, $cabang, $this->pengguna(Peran::Utama), [$this->baris($this->kategori(), 'Konsumsi', 1, 2000000)]);

        return [$cabang, $kegiatan];
    }

    public function test_setelah_mencatat_pengeluaran_pengguna_diarahkan_ke_invoice_untuk_pengeluaran_itu(): void
    {
        [$cabang, $kegiatan] = $this->siapkanKegiatanDenganRab();

        Livewire::actingAs($cabang)->test(Catat::class)
            ->set('idKegiatan', $kegiatan->id_kegiatan)
            ->set('idVendor', $this->vendor()->id_vendor)
            ->set('deskripsi', 'Konsumsi hari pertama')
            ->set('alokasi', [['no_rincian' => 1, 'jumlah' => 500000]])
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('invoice.input', ['pengeluaran' => Pengeluaran::first()->id_pengeluaran]));
    }

    public function test_halaman_invoice_memilih_pengeluaran_dari_parameter(): void
    {
        [$cabang, $kegiatan] = $this->siapkanKegiatanDenganRab();
        $p = app(PengeluaranService::class)->catat($cabang, [
            'id_kegiatan' => $kegiatan->id_kegiatan, 'id_vendor' => $this->vendor()->id_vendor, 'tgl_bayar' => '2026-11-10',
            'total_pengeluaran' => 500000, 'deskripsi' => 'Konsumsi', 'alokasi' => [['no_rincian' => 1, 'jumlah' => 500000]],
        ]);

        $this->actingAs($cabang)->get(route('invoice.input', ['pengeluaran' => $p->id_pengeluaran]))
            ->assertOk()->assertSee('idAwal: '.$p->id_pengeluaran, false);
    }

    // ---- Atur ulang: membuka pengeluaran yang sedang diperiksa (mode ubah) ----

    private function pengeluaranSatuJutaLimaRatus(): array
    {
        [$cabang, $kegiatan] = $this->siapkanKegiatanDenganRab(); // RAB konsumsi Rp2.000.000
        $vendor = $this->vendor();
        $p = app(PengeluaranService::class)->catat($cabang, [
            'id_kegiatan' => $kegiatan->id_kegiatan, 'id_vendor' => $vendor->id_vendor, 'tgl_bayar' => '2026-11-10',
            'total_pengeluaran' => 1500000, 'deskripsi' => 'Konsumsi salah nominal', 'alokasi' => [['no_rincian' => 1, 'jumlah' => 1500000]],
        ]);

        return [$cabang, $kegiatan, $vendor, $p];
    }
}
