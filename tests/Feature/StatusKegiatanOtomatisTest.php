<?php

namespace Tests\Feature;

use App\Enums\KegiatanStatus;
use App\Enums\Peran;
use App\Livewire\Pengeluaran\Catat;
use App\Livewire\Reimbursement\Ajukan;
use App\Models\JejakAudit;
use App\Services\StatusKegiatanOtomatis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

/** Kegiatan otomatis menjadi Selesai setelah tanggal selesainya lewat (pergantian hari sesudah 23.59). */
class StatusKegiatanOtomatisTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private function kegiatanDenganTanggal(string $status, int $mulaiHariLalu, int $selesaiHariLalu): \App\Models\Kegiatan
    {
        return $this->kegiatan([
            'status' => $status,
            'tgl_mulai' => now()->subDays($mulaiHariLalu)->toDateString(),
            'tgl_selesai' => now()->subDays($selesaiHariLalu)->toDateString(),
        ]);
    }

    public function test_kegiatan_berjalan_yang_tanggal_selesainya_kemarin_menjadi_selesai(): void
    {
        $k = $this->kegiatanDenganTanggal('berjalan', 3, 1);

        $this->assertSame(1, app(StatusKegiatanOtomatis::class)->jalankan());
        $this->assertSame(KegiatanStatus::Selesai, $k->fresh()->status);

        $audit = JejakAudit::where('aksi', 'kegiatan.selesai_otomatis')->first();
        $this->assertNotNull($audit);
        $this->assertNull($audit->id_user); // dilakukan sistem
    }

    public function test_kegiatan_yang_berakhir_hari_ini_masih_berjalan_sampai_pergantian_hari(): void
    {
        $k = $this->kegiatanDenganTanggal('berjalan', 2, 0);

        $this->assertSame(0, app(StatusKegiatanOtomatis::class)->jalankan());
        $this->assertSame(KegiatanStatus::Berjalan, $k->fresh()->status);
    }

    public function test_kegiatan_direncanakan_yang_sudah_lewat_juga_menjadi_selesai(): void
    {
        $k = $this->kegiatanDenganTanggal('direncanakan', 5, 2);

        app(StatusKegiatanOtomatis::class)->jalankan();

        $this->assertSame(KegiatanStatus::Selesai, $k->fresh()->status);
    }

    public function test_kegiatan_dibatalkan_dan_yang_belum_lewat_tidak_berubah(): void
    {
        $batal = $this->kegiatanDenganTanggal('dibatalkan', 5, 2);
        $depan = $this->kegiatan(['status' => 'berjalan', 'tgl_mulai' => now()->toDateString(), 'tgl_selesai' => now()->addDays(3)->toDateString()]);

        app(StatusKegiatanOtomatis::class)->jalankan();

        $this->assertSame(KegiatanStatus::Dibatalkan, $batal->fresh()->status);
        $this->assertSame(KegiatanStatus::Berjalan, $depan->fresh()->status);
    }

    public function test_perintah_artisan_menjalankan_pembaruan(): void
    {
        $k = $this->kegiatanDenganTanggal('berjalan', 3, 1);

        $this->artisan('kegiatan:selesaikan')->expectsOutputToContain('1 kegiatan diubah menjadi Selesai.')->assertSuccessful();
        $this->assertSame(KegiatanStatus::Selesai, $k->fresh()->status);
    }

    public function test_pembaruan_juga_berjalan_otomatis_saat_pengguna_membuka_aplikasi(): void
    {
        Cache::flush();
        $k = $this->kegiatanDenganTanggal('berjalan', 3, 1);

        $this->actingAs($this->pengguna(Peran::Cabang))->get(route('dasbor.cabang'))->assertOk();

        $this->assertSame(KegiatanStatus::Selesai, $k->fresh()->status);
    }

    public function test_kegiatan_selesai_masih_dapat_dipakai_untuk_pengeluaran_dan_reimbursement(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $utama = $this->pengguna(Peran::Utama);
        $k = $this->kegiatanDenganTanggal('selesai', 5, 2);
        $this->rabDisetujui($k, $cabang, $utama, [$this->baris($this->kategori(), 'Konsumsi', 1, 1000000)]);

        Livewire::actingAs($cabang)->test(Catat::class)->assertSee($k->nama_kegiatan);
        Livewire::actingAs($cabang)->test(Ajukan::class)->assertSee($k->nama_kegiatan);
    }

    public function test_kegiatan_dibatalkan_tidak_muncul_untuk_pengeluaran_dan_reimbursement(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $utama = $this->pengguna(Peran::Utama);
        $k = $this->kegiatan(['nama_kegiatan' => 'Kegiatan Dibatalkan Uji']);
        $this->rabDisetujui($k, $cabang, $utama, [$this->baris($this->kategori(), 'Konsumsi', 1, 1000000)]);
        $k->update(['status' => KegiatanStatus::Dibatalkan]);

        Livewire::actingAs($cabang)->test(Catat::class)->assertDontSee('Kegiatan Dibatalkan Uji');
        Livewire::actingAs($cabang)->test(Ajukan::class)->assertDontSee('Kegiatan Dibatalkan Uji');
    }
}
