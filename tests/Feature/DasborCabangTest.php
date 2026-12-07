<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Enums\RabStatus;
use App\Livewire\DasborCabang;
use App\Models\Pengeluaran;
use App\Models\Reimbursement;
use App\Services\RabService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class DasborCabangTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_dasbor_menampilkan_statistik_organisasi(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $utama = $this->pengguna(Peran::Utama);
        $kegiatan = $this->kegiatan(['tgl_mulai' => now()->subDay()->toDateString(), 'tgl_selesai' => now()->addDays(3)->toDateString()]);
        $this->vendor('Vendor A');
        $this->vendor('Vendor B');
        $this->rabDisetujui($kegiatan, $cabang, $utama, [$this->baris($this->kategori(), 'Konsumsi', 1, 1000000)]);

        Pengeluaran::create([
            'id_kegiatan' => $kegiatan->id_kegiatan,
            'id_vendor' => $this->vendor('Vendor C')->id_vendor,
            'id_user' => $cabang->id_user,
            'tgl_bayar' => now()->toDateString(),
            'total_pengeluaran' => 900000,
            'deskripsi' => 'Konsumsi',
        ]);

        $komponen = Livewire::actingAs($cabang)->test(DasborCabang::class);
        $statistik = $komponen->viewData('statistik');

        $this->assertSame(1, $statistik['kegiatanAktif']);
        $this->assertSame(3, $statistik['vendor']);
        $this->assertSame(900000.0, $statistik['pengeluaranBulanIni']);
        $this->assertSame(1, $statistik['invoiceBelumDiverifikasi']); // pengeluaran belum berinvoice

        $komponen->assertSee('Total Kegiatan Aktif')->assertSee("Rp\u{00A0}900.000")->assertSee('Berlangsung')->assertSee('Grafik Pengeluaran');
    }

    public function test_sisa_anggaran_menipis_dihitung_dari_ambang_20_persen(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan();
        $this->rabDisetujui($kegiatan, $cabang, $this->pengguna(Peran::Utama), [$this->baris($this->kategori(), 'Konsumsi', 1, 1000000)]);

        // Realisasi 850.000 dari 1.000.000 -> sisa 15% (<= 20%) = menipis.
        app(\App\Services\PengeluaranService::class)->catat($cabang, [
            'id_kegiatan' => $kegiatan->id_kegiatan,
            'id_vendor' => $this->vendor()->id_vendor,
            'tgl_bayar' => now()->toDateString(),
            'total_pengeluaran' => 850000,
            'deskripsi' => 'Konsumsi',
            'alokasi' => [['no_rincian' => 1, 'jumlah' => 850000]],
        ]);

        $statistik = Livewire::actingAs($cabang)->test(DasborCabang::class)->viewData('statistik');

        $this->assertSame(150000.0, $statistik['sisaMenipis']);
        $this->assertSame(1, $statistik['jumlahMenipis']);
    }

    public function test_rab_perlu_revisi_hanya_menghitung_versi_terbaru(): void // AB-01
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $utama = $this->pengguna(Peran::Utama);
        $service = app(RabService::class);
        $kegiatan = $this->kegiatan();
        $rincian = [$this->baris($this->kategori(), 'Konsumsi', 1, 1000000)];

        $v1 = $service->buat($cabang, $kegiatan->id_kegiatan, $rincian);
        $service->ajukan($cabang, $v1);
        $service->putuskan($utama, $v1, 'kembalikan', 'Revisi');

        $this->assertSame(1, Livewire::actingAs($cabang)->test(DasborCabang::class)->viewData('statistik')['rabPerluRevisi']);

        // Setelah versi 2 dibuat, versi 1 yang "perlu revisi" tidak lagi dihitung.
        $service->revisi($cabang, $v1->fresh(), $rincian);

        $this->assertSame(0, Livewire::actingAs($cabang)->test(DasborCabang::class)->viewData('statistik')['rabPerluRevisi']);
    }

    public function test_versi_lama_tidak_dapat_direvisi_lagi(): void // AB-01 di Policy
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $utama = $this->pengguna(Peran::Utama);
        $service = app(RabService::class);
        $rincian = [$this->baris($this->kategori(), 'Konsumsi', 1, 1000000)];

        $v1 = $service->buat($cabang, $this->kegiatan()->id_kegiatan, $rincian);
        $service->ajukan($cabang, $v1);
        $service->putuskan($utama, $v1, 'kembalikan', 'Revisi');
        $service->revisi($cabang, $v1->fresh(), $rincian);

        $this->assertSame(RabStatus::PerluRevisi, $v1->fresh()->status);
        $this->assertFalse($cabang->can('revisi', $v1->fresh()));

        $this->expectException(AuthorizationException::class);
        $service->revisi($cabang, $v1->fresh(), $rincian);
    }

    public function test_reimbursement_menunggu_lama_dihitung_setelah_lima_hari(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan();

        $lama = Reimbursement::create([
            'id_kegiatan' => $kegiatan->id_kegiatan, 'id_user' => $cabang->id_user, 'total_diajukan' => 100000,
            'nama_bank' => 'Bank X', 'no_rekening' => '1234567890', 'atas_nama' => 'Uji',
            'tgl_diajukan' => now()->subDays(8),
        ]);

        $komponen = Livewire::actingAs($cabang)->test(DasborCabang::class);

        $this->assertSame(1, $komponen->viewData('menungguLama'));
        $this->assertSame(1, $komponen->viewData('statistik')['reimbursementMenunggu']);
        $this->assertNotNull($lama);
    }

    public function test_kalender_menandai_hari_ini_dan_hari_kegiatan(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $this->kegiatan(['tgl_mulai' => now()->toDateString(), 'tgl_selesai' => now()->toDateString()]);

        $kalender = Livewire::actingAs($cabang)->test(DasborCabang::class)->viewData('kalender');
        $sel = collect($kalender['minggu'])->flatten(1)->filter()->firstWhere('hariIni', true);

        $this->assertSame(now()->day, $sel['hari']);
        $this->assertTrue($sel['adaKegiatan']);
        $this->assertSame(now()->translatedFormat('F Y'), $kalender['judul']);
    }

    public function test_daftar_kegiatan_hanya_memuat_yang_berlangsung_dan_akan_datang(): void
    {
        $this->kegiatan(['nama_kegiatan' => 'Kegiatan Sudah Lewat', 'tgl_mulai' => now()->subDays(10)->toDateString(), 'tgl_selesai' => now()->subDays(2)->toDateString()]);
        $this->kegiatan(['nama_kegiatan' => 'Kegiatan Berlangsung', 'tgl_mulai' => now()->subDay()->toDateString(), 'tgl_selesai' => now()->addDays(2)->toDateString()]);
        $this->kegiatan(['nama_kegiatan' => 'Kegiatan Selesai Hari Ini', 'tgl_mulai' => now()->subDays(3)->toDateString(), 'tgl_selesai' => now()->toDateString()]);
        $this->kegiatan(['nama_kegiatan' => 'Kegiatan Mendatang', 'tgl_mulai' => now()->addDays(5)->toDateString(), 'tgl_selesai' => now()->addDays(6)->toDateString()]);

        Livewire::actingAs($this->pengguna(Peran::Cabang))->test(DasborCabang::class)
            ->assertDontSee('Kegiatan Sudah Lewat')
            ->assertSee('Kegiatan Berlangsung')
            ->assertSee('Kegiatan Selesai Hari Ini')
            ->assertSee('Kegiatan Mendatang');
    }
}
