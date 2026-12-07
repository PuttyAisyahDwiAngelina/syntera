<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Enums\RabStatus;
use App\Livewire\Pengeluaran\Catat;
use App\Livewire\Rab\Detail;
use App\Livewire\Rab\Susun;
use App\Services\RabService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class HalamanTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get(route('dasbor.cabang'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('Masuk')->assertSee('Belum punya akun?');
    }

    public function test_beranda_mengarahkan_sesuai_peran(): void
    {
        $this->actingAs($this->pengguna(Peran::Cabang))->get(route('beranda'))->assertRedirect(route('dasbor.cabang'));
        $this->actingAs($this->pengguna(Peran::Utama))->get(route('beranda'))->assertRedirect(route('dasbor.utama'));
    }

    public function test_dasbor_dan_navigasi_berbeda_per_peran(): void
    {
        $this->actingAs($this->pengguna(Peran::Cabang))->get(route('dasbor.cabang'))
            ->assertOk()->assertSee('Dashboard Kegiatan')->assertSee('Pencatatan Pengeluaran')->assertDontSee('Verifikasi RAB');

        $this->actingAs($this->pengguna(Peran::Utama))->get(route('dasbor.utama'))
            ->assertOk()->assertSee('Dashboard Verifikasi')->assertSee('Verifikasi RAB')->assertDontSee('Pencatatan Pengeluaran');
    }

    public function test_halaman_peran_lain_ditolak(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $utama = $this->pengguna(Peran::Utama);

        $this->actingAs($cabang)->get(route('dasbor.utama'))->assertForbidden();
        $this->actingAs($utama)->get(route('dasbor.cabang'))->assertForbidden();
        $this->actingAs($utama)->get(route('invoice.input'))->assertForbidden();
        $this->actingAs($utama)->get(route('rab.susun'))->assertForbidden();
    }

    public function test_halaman_input_invoice_memuat_komponen_ocr(): void
    {
        $this->actingAs($this->pengguna(Peran::Cabang))->get(route('invoice.input'))
            ->assertOk()->assertSee('invoiceOcr', false)->assertSee('urlVerifikasi', false);
    }

    public function test_susun_rab_menghitung_total_dan_menyimpan_draf(): void // KF-010 lewat UI
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan();
        $kategori = $this->kategori();

        Livewire::actingAs($cabang)->test(Susun::class)
            ->set('idKegiatan', $kegiatan->id_kegiatan)
            ->set('rincian', [
                ['id_kategori' => $kategori->id_kategori, 'uraian' => 'Konsumsi', 'kuantitas' => 40, 'satuan' => 'porsi', 'harga_satuan' => 50000],
                ['id_kategori' => $kategori->id_kategori, 'uraian' => 'Snack', 'kuantitas' => 1, 'satuan' => 'paket', 'harga_satuan' => 1500000],
            ])
            ->assertSet('total', 3500000.0)
            ->call('simpan', false)
            ->assertHasNoErrors()
            ->assertRedirect(route('rab.daftar'));

        $rab = $kegiatan->pengajuanRab()->first();
        $this->assertSame(RabStatus::Draf, $rab->status);
        $this->assertSame(3500000.0, $rab->total_rab);
    }

    public function test_susun_rab_memvalidasi_input(): void
    {
        Livewire::actingAs($this->pengguna(Peran::Cabang))->test(Susun::class)
            ->call('simpan', false)
            ->assertHasErrors(['idKegiatan', 'rincian.0.id_kategori', 'rincian.0.uraian', 'rincian.0.harga_satuan']);
    }

    public function test_detail_menyembunyikan_keputusan_dan_menolak_di_server_bila_penyetuju_sama_dengan_pengaju(): void // AB-03
    {
        $dimas = $this->pengguna(Peran::Cabang, Peran::Utama);
        $service = app(RabService::class);
        $rab = $service->buat($dimas, $this->kegiatan()->id_kegiatan, [$this->baris($this->kategori(), 'Konsumsi', 1, 1000000)]);
        $service->ajukan($dimas, $rab);

        Livewire::actingAs($dimas)->test(Detail::class, ['rab' => $rab->fresh()])
            ->assertSee('Anda tidak dapat memutuskan RAB ini')
            ->assertSee('tidak boleh sama dengan pengaju')
            ->assertDontSee('Kembalikan untuk Revisi')
            // Walau tombol disembunyikan, pemanggilan langsung tetap ditolak server.
            ->call('putuskan', 'setujui')
            ->assertDispatched('toast', tipe: 'galat', pesan: 'Penyetuju RAB tidak boleh sama dengan pengaju (AB-03).');

        $this->assertSame(RabStatus::Diajukan, $rab->fresh()->status);
    }

    public function test_utama_menyetujui_dari_halaman_detail(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $utama = $this->pengguna(Peran::Utama);
        $service = app(RabService::class);
        $rab = $service->buat($cabang, $this->kegiatan()->id_kegiatan, [$this->baris($this->kategori(), 'Konsumsi', 1, 1000000)]);
        $service->ajukan($cabang, $rab);

        Livewire::actingAs($utama)->test(Detail::class, ['rab' => $rab->fresh()])
            ->assertSee('Keputusan Utama')
            ->call('putuskan', 'setujui')
            ->assertDispatched('toast', tipe: 'sukses');

        $this->assertSame(RabStatus::Disetujui, $rab->fresh()->status);
    }

    public function test_detail_menolak_tanpa_catatan(): void // KF-014
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $utama = $this->pengguna(Peran::Utama);
        $service = app(RabService::class);
        $rab = $service->buat($cabang, $this->kegiatan()->id_kegiatan, [$this->baris($this->kategori(), 'Konsumsi', 1, 1000000)]);
        $service->ajukan($cabang, $rab);

        Livewire::actingAs($utama)->test(Detail::class, ['rab' => $rab->fresh()])
            ->call('putuskan', 'tolak')
            ->assertHasErrors('catatan');

        $this->assertSame(RabStatus::Diajukan, $rab->fresh()->status);
    }

    public function test_catat_pengeluaran_menampilkan_pelanggaran_ab04_sebagai_toast(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan();
        $this->rabDisetujui($kegiatan, $cabang, $this->pengguna(Peran::Utama), [$this->baris($this->kategori(), 'Konsumsi', 1, 1000000)]);

        Livewire::actingAs($cabang)->test(Catat::class)
            ->set('idKegiatan', $kegiatan->id_kegiatan)
            ->set('idVendor', $this->vendor()->id_vendor)
            ->set('deskripsi', 'Konsumsi berlebih')
            ->set('alokasi', [['no_rincian' => 1, 'jumlah' => 1500000]])
            ->call('simpan')
            ->assertDispatched('toast', tipe: 'galat', pesan: 'Melebihi sisa anggaran pos Rp500.000 (kategori Konsumsi).');
    }
}
