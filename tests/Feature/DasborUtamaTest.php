<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Enums\RabStatus;
use App\Livewire\DasborUtama;
use App\Models\PenerimaanDanaSponsor;
use App\Models\Pengeluaran;
use App\Models\Reimbursement;
use App\Models\Sponsor;
use App\Services\RabService;
use App\Services\ReimbursementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class DasborUtamaTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private function sponsorMasuk(int $jumlah, int $idKegiatan, string $tgl): void
    {
        PenerimaanDanaSponsor::create([
            'id_sponsor' => Sponsor::firstOrCreate(['nama_sponsor' => 'PT Nusantara'.$jumlah])->id_sponsor,
            'id_kegiatan' => $idKegiatan,
            'id_user' => $this->pengguna(Peran::Utama)->id_user,
            'tgl_terima' => $tgl,
            'jumlah_diterima' => $jumlah,
        ]);
    }

    public function test_dasbor_menampilkan_judul_dan_kartu_sesuai_rancangan(): void
    {
        $this->actingAs($this->pengguna(Peran::Utama))->get(route('dasbor.utama'))
            ->assertOk()
            ->assertSee('Dashboard Verifikasi')
            ->assertSee('RAB Menunggu Verifikasi')->assertSee('Sponsor Aktif')->assertSee('Dana Sponsor Masuk')
            ->assertSee('Reimbursement Diproses')->assertSee('Saldo Kas Berjalan')->assertSee('RAB Ditolak Bulan Ini')
            ->assertSee('Reimbursement &gt; 5 Hari', false)->assertSee('Kegiatan Melebihi Anggaran')
            ->assertSee('Grafik Pemasukan Dana Sponsor')
            ->assertSee('Reimbursement Siap Dicairkan');
    }

    public function test_statistik_keuangan_dan_saldo_kas(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan();
        $this->sponsorMasuk(10000000, $kegiatan->id_kegiatan, now()->toDateString());
        $this->sponsorMasuk(5000000, $kegiatan->id_kegiatan, now()->toDateString());
        Pengeluaran::create([
            'id_kegiatan' => $kegiatan->id_kegiatan, 'id_vendor' => $this->vendor()->id_vendor, 'id_user' => $cabang->id_user,
            'tgl_bayar' => now()->toDateString(), 'total_pengeluaran' => 4000000, 'deskripsi' => 'Biaya',
        ]);

        $statistik = Livewire::actingAs($this->pengguna(Peran::Utama))->test(DasborUtama::class)->viewData('statistik');

        $this->assertSame(15000000.0, $statistik['sponsorMasuk']);
        $this->assertSame(11000000.0, $statistik['saldoKas']);   // 15 jt masuk - 4 jt pengeluaran
        $this->assertSame(2, $statistik['sponsorAktif']);          // dua sponsor mendanai kegiatan aktif
        $this->assertSame(0, $statistik['melebihiAnggaran']);
    }

    public function test_saldo_kas_negatif_ditampilkan_dengan_tanda_minus(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan();
        Pengeluaran::create([
            'id_kegiatan' => $kegiatan->id_kegiatan, 'id_vendor' => $this->vendor()->id_vendor, 'id_user' => $cabang->id_user,
            'tgl_bayar' => now()->toDateString(), 'total_pengeluaran' => 2500000, 'deskripsi' => 'Biaya',
        ]);

        Livewire::actingAs($this->pengguna(Peran::Utama))->test(DasborUtama::class)->assertSee("-Rp\u{00A0}2.500.000");
    }

    public function test_sponsor_pada_kegiatan_selesai_tidak_dihitung_aktif(): void
    {
        $kegiatan = $this->kegiatan(['status' => 'selesai']);
        $this->sponsorMasuk(1000000, $kegiatan->id_kegiatan, now()->toDateString());

        $this->assertSame(0, Livewire::actingAs($this->pengguna(Peran::Utama))->test(DasborUtama::class)->viewData('statistik')['sponsorAktif']);
    }

    public function test_rab_tertunda_dan_ditolak_bulan_ini(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $utama = $this->pengguna(Peran::Utama);
        $service = app(RabService::class);
        $rincian = [$this->baris($this->kategori(), 'Konsumsi', 1, 1000000)];

        // RAB lama (diajukan 5 hari lalu) -> tertunda.
        $lama = $service->buat($cabang, $this->kegiatan(['nama_kegiatan' => 'Kegiatan Lama'])->id_kegiatan, $rincian);
        $service->ajukan($cabang, $lama);
        $lama->forceFill(['tgl_diajukan' => now()->subDays(5)])->saveQuietly();

        // RAB baru (diajukan hari ini) -> belum tertunda.
        $baru = $service->buat($cabang, $this->kegiatan(['nama_kegiatan' => 'Kegiatan Baru'])->id_kegiatan, $rincian);
        $service->ajukan($cabang, $baru);

        // RAB ditolak bulan ini.
        $ditolak = $service->buat($cabang, $this->kegiatan(['nama_kegiatan' => 'Kegiatan Ditolak'])->id_kegiatan, $rincian);
        $service->ajukan($cabang, $ditolak);
        $service->putuskan($utama, $ditolak, 'tolak', 'Anggaran tidak wajar.');

        $komponen = Livewire::actingAs($utama)->test(DasborUtama::class);

        $this->assertSame(2, $komponen->viewData('statistik')['rabMenunggu']);
        $this->assertSame(1, $komponen->viewData('rabTertunda'));
        $this->assertSame(1, $komponen->viewData('statistik')['rabDitolakBulanIni']);
        $this->assertSame(RabStatus::Ditolak, $ditolak->fresh()->status);
    }

    public function test_reimbursement_diproses_lama_dan_siap_dicairkan(): void
    {
        Storage::fake('local');
        $cabang = $this->pengguna(Peran::Cabang);
        $utama = $this->pengguna(Peran::Utama);
        $kegiatan = $this->kegiatan();
        $rab = $this->rabDisetujui($kegiatan, $cabang, $utama, [$this->baris($this->kategori(), 'Konsumsi', 1, 3000000)]);
        $layanan = app(ReimbursementService::class);

        $r = $layanan->ajukan($cabang, [
            'id_kegiatan' => $kegiatan->id_kegiatan, 'nama_bank' => 'Bank X', 'no_rekening' => '1234567890', 'atas_nama' => 'Uji',
            'detail' => [['id_rab' => $rab->id_rab, 'no_rincian' => 1, 'jumlah' => 650000, 'keterangan' => null, 'bukti' => UploadedFile::fake()->image('b.jpg')]],
        ]);
        $layanan->putuskan($utama, $r, 'setujui');
        Reimbursement::whereKey($r->id_reimbursement)->update(['tgl_diajukan' => now()->subDays(8)]);

        $komponen = Livewire::actingAs($utama)->test(DasborUtama::class);

        $this->assertSame(650000.0, $komponen->viewData('statistik')['reimbursementDiproses']);
        $this->assertSame(1, $komponen->viewData('statistik')['reimbursementLama']);
        $this->assertSame(1, $komponen->viewData('menungguPencairan'));
        $komponen->assertSee('Total menunggu pencairan: 1');
    }

    public function test_sidebar_utama_sesuai_rancangan(): void
    {
        $this->actingAs($this->pengguna(Peran::Utama))->get(route('dasbor.utama'))
            ->assertOk()
            ->assertSeeInOrder(['Dashboard', 'Verifikasi', 'Verifikasi RAB', 'Verifikasi Reimbursement', 'Keuangan', 'Sponsor &amp; Dana Masuk', 'Laporan', 'Pengaturan', 'Akun Pengguna'], false)
            ->assertDontSee('Pencatatan Pengeluaran')
            ->assertDontSee('Akun Perkiraan'); // dipindah ke halaman Laporan
    }

    public function test_foto_profil_menautkan_ke_akun_saya(): void
    {
        $this->actingAs($this->pengguna(Peran::Utama))->get(route('dasbor.utama'))->assertSee(route('akun.saya'), false);
    }
}
