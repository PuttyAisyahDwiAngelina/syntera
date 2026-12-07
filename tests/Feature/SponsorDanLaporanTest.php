<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Jobs\GenerateLaporanJob;
use App\Models\Kegiatan;
use App\Models\Pengeluaran;
use App\Models\Sponsor;
use App\Models\User;
use App\Services\PengeluaranService;
use App\Services\SponsorService;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class SponsorDanLaporanTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private function terimaSponsor(User $utama, Kegiatan $kegiatan, int $jumlah, string $tgl = '2026-11-05'): void
    {
        $sponsor = Sponsor::firstOrCreate(['nama_sponsor' => 'PT Nusantara Sehat Sejahtera']);

        app(SponsorService::class)->terima($utama, [
            'id_sponsor' => $sponsor->id_sponsor,
            'id_kegiatan' => $kegiatan->id_kegiatan,
            'tgl_terima' => $tgl,
            'jumlah_diterima' => $jumlah,
        ]);
    }

    private function biaya(Kegiatan $kegiatan, User $cabang, int $jumlah, string $tgl): void
    {
        Pengeluaran::create([
            'id_kegiatan' => $kegiatan->id_kegiatan,
            'id_vendor' => $this->vendor('Vendor '.$jumlah)->id_vendor,
            'id_user' => $cabang->id_user,
            'tgl_bayar' => $tgl,
            'total_pengeluaran' => $jumlah,
            'deskripsi' => 'Biaya',
        ]);
    }

    public function test_pendapatan_sponsor_diakui_sesuai_realisasi_biaya_bukan_saat_kas_diterima(): void // KF-040, KF-041, AB-10
    {
        $utama = $this->pengguna(Peran::Utama);
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan();
        $service = app(SponsorService::class);

        $this->terimaSponsor($utama, $kegiatan, 10000000);

        // Saat kas diterima: seluruhnya liabilitas.
        $awal = $service->pengakuan($kegiatan);
        $this->assertSame(0.0, $awal['pendapatan_diakui']);
        $this->assertSame(10000000.0, $awal['dana_diterima_di_muka']);

        // Contoh PRD 7.4: biaya terealisasi Rp4.000.000 -> pendapatan Rp4.000.000, sisa Rp6.000.000.
        $this->biaya($kegiatan, $cabang, 4000000, '2026-11-12');
        $tengah = $service->pengakuan($kegiatan);
        $this->assertSame(4000000.0, $tengah['pendapatan_diakui']);
        $this->assertSame(6000000.0, $tengah['dana_diterima_di_muka']);

        // Biaya melebihi dana sponsor: pendapatan dibatasi sebesar dana yang diterima.
        $this->biaya($kegiatan, $cabang, 8000000, '2026-11-15');
        $akhir = $service->pengakuan($kegiatan);
        $this->assertSame(10000000.0, $akhir['pendapatan_diakui']);
        $this->assertSame(0.0, $akhir['dana_diterima_di_muka']);
    }

    public function test_hanya_utama_yang_dapat_mencatat_dana_sponsor(): void
    {
        $this->expectException(AuthorizationException::class);

        $this->terimaSponsor($this->pengguna(Peran::Cabang), $this->kegiatan(), 1000000);
    }

    public function test_endpoint_mencatat_dana_sponsor_dan_pengakuan(): void
    {
        $utama = $this->pengguna(Peran::Utama);
        $kegiatan = $this->kegiatan();
        $sponsor = Sponsor::create(['nama_sponsor' => 'Bank Mitra Olahraga Nasional']);

        $this->actingAs($utama)
            ->postJson(route('sponsor.terima'), [
                'id_sponsor' => $sponsor->id_sponsor,
                'id_kegiatan' => $kegiatan->id_kegiatan,
                'tgl_terima' => '2026-11-05',
                'jumlah_diterima' => 5000000,
            ])
            ->assertCreated();

        $this->actingAs($utama)
            ->getJson(route('sponsor.pengakuan', $kegiatan))
            ->assertOk()
            ->assertJsonPath('pendapatan_diakui', 0)
            ->assertJsonPath('dana_diterima_di_muka', 5000000);
    }

    public function test_job_menyusun_laporan_laba_rugi_dan_menyimpannya(): void // KF-036
    {
        Storage::fake('local');
        $utama = $this->pengguna(Peran::Utama);
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan();
        $this->rabDisetujui($kegiatan, $cabang, $utama, [$this->baris($this->kategori(), 'Konsumsi', 1, 6000000)]);

        app(PengeluaranService::class)->catat($cabang, [
            'id_kegiatan' => $kegiatan->id_kegiatan,
            'id_vendor' => $this->vendor()->id_vendor,
            'tgl_bayar' => '2026-11-12',
            'total_pengeluaran' => 4000000,
            'deskripsi' => 'Konsumsi',
            'alokasi' => [['no_rincian' => 1, 'jumlah' => 4000000]],
        ]);
        $this->terimaSponsor($utama, $kegiatan, 10000000);

        $token = '11111111-1111-4111-8111-111111111111';
        GenerateLaporanJob::dispatchSync($token, 'laba_rugi', ['dari' => '2026-11-01', 'sampai' => '2026-11-30', 'id_kegiatan' => null], $utama->id_user);

        $status = Cache::get(GenerateLaporanJob::kunciCache($token));
        $this->assertSame('selesai', $status['status']);

        $hasil = json_decode(Storage::disk('local')->get($status['berkas']), true);
        $this->assertEquals(4000000.0, $hasil['konsolidasi']['pendapatan_sponsor']);
        $this->assertEquals(4000000.0, $hasil['konsolidasi']['total_beban']);
        $this->assertEquals(0.0, $hasil['konsolidasi']['laba_rugi']);
        $this->assertEquals(6000000.0, $hasil['konsolidasi']['dana_sponsor_di_muka']);
    }

    public function test_laba_rugi_periode_hanya_memuat_pengakuan_pada_periode_itu(): void
    {
        $utama = $this->pengguna(Peran::Utama);
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan();
        $this->terimaSponsor($utama, $kegiatan, 10000000);
        $this->biaya($kegiatan, $cabang, 3000000, '2026-11-10'); // Oktober-November
        $this->biaya($kegiatan, $cabang, 2000000, '2026-12-05'); // Desember

        $laporan = app(\App\Services\LaporanService::class)->labaRugi(Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31'));

        $this->assertSame(2000000.0, $laporan['konsolidasi']['pendapatan_sponsor']); // hanya yang diakui di Desember
    }

    public function test_endpoint_laporan_antre_status_dan_hasil_hanya_untuk_peminta(): void
    {
        Storage::fake('local');
        $utama = $this->pengguna(Peran::Utama);
        $lain = $this->pengguna(Peran::Utama);
        $this->kegiatan();

        $token = $this->actingAs($utama)
            ->postJson(route('laporan.buat'), ['jenis' => 'laba_rugi', 'dari' => '2026-11-01', 'sampai' => '2026-11-30'])
            ->assertStatus(202)
            ->json('token');

        // Antrean "sync" pada pengujian: job langsung selesai.
        $this->actingAs($utama)->getJson(route('laporan.status', $token))->assertOk()->assertJsonPath('status', 'selesai');
        $this->actingAs($utama)->getJson(route('laporan.hasil', $token))->assertOk()->assertJsonPath('jenis', 'laba_rugi');

        $this->actingAs($lain)->getJson(route('laporan.status', $token))->assertNotFound();
    }

    public function test_cabang_tidak_dapat_membuat_laporan(): void
    {
        $this->actingAs($this->pengguna(Peran::Cabang))
            ->postJson(route('laporan.buat'), ['jenis' => 'realisasi_anggaran'])
            ->assertForbidden();
    }

    public function test_laporan_realisasi_anggaran(): void // KF-035
    {
        $utama = $this->pengguna(Peran::Utama);
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan();
        $this->rabDisetujui($kegiatan, $cabang, $utama, [$this->baris($this->kategori(), 'Konsumsi', 1, 2000000)]);

        app(PengeluaranService::class)->catat($cabang, [
            'id_kegiatan' => $kegiatan->id_kegiatan,
            'id_vendor' => $this->vendor()->id_vendor,
            'tgl_bayar' => '2026-11-12',
            'total_pengeluaran' => 500000,
            'deskripsi' => 'Konsumsi',
            'alokasi' => [['no_rincian' => 1, 'jumlah' => 500000]],
        ]);

        $laporan = app(\App\Services\LaporanService::class)->realisasiAnggaran();

        $this->assertSame(2000000.0, $laporan['kegiatan'][0]['total_anggaran']);
        $this->assertSame(500000.0, $laporan['kegiatan'][0]['total_realisasi']);
        $this->assertSame(1500000.0, $laporan['kegiatan'][0]['total_sisa']);
        $this->assertSame(25.0, $laporan['kegiatan'][0]['rincian'][0]['persen_realisasi']);
    }
}
