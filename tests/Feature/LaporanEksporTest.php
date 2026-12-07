<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Jobs\GenerateLaporanJob;
use App\Livewire\Laporan\Halaman;
use App\Livewire\Master\DaftarAkun;
use App\Models\Kegiatan;
use App\Models\Sponsor;
use App\Services\PengeluaranService;
use App\Services\SponsorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class LaporanEksporTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private const TOKEN = '22222222-2222-4222-8222-222222222222';

    /** Data: RAB Rp6 juta, pengeluaran Rp4 juta, sponsor Rp10 juta -> pendapatan diakui Rp4 juta (AB-10). */
    private function siapkanData(): Kegiatan
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $utama = $this->pengguna(Peran::Utama);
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

        app(SponsorService::class)->terima($utama, [
            'id_sponsor' => Sponsor::create(['nama_sponsor' => 'PT Nusantara Sehat'])->id_sponsor,
            'id_kegiatan' => $kegiatan->id_kegiatan,
            'tgl_terima' => '2026-11-05',
            'jumlah_diterima' => 10000000,
        ]);

        return $kegiatan;
    }

    private function jalankan(string $jenis): array
    {
        GenerateLaporanJob::dispatchSync(self::TOKEN, $jenis, ['dari' => '2026-11-01', 'sampai' => '2026-11-30', 'id_kegiatan' => null], 1);

        return Cache::get(GenerateLaporanJob::kunciCache(self::TOKEN));
    }

    #[DataProvider('jenisLaporan')]
    public function test_job_menghasilkan_json_excel_dan_pdf_untuk_setiap_jenis(string $jenis): void // AE-02
    {
        Storage::fake('local');
        $this->siapkanData();

        $status = $this->jalankan($jenis);

        $this->assertSame('selesai', $status['status']);
        foreach (['berkas', 'xlsx', 'pdf'] as $kunci) {
            Storage::disk('local')->assertExists($status[$kunci]);
        }
        $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($status['pdf']));
        $this->assertGreaterThan(1000, Storage::disk('local')->size($status['xlsx']));
        $this->assertStringEndsWith('.xlsx', $status['nama_xlsx']);
    }

    public static function jenisLaporan(): array
    {
        return [['laba_rugi'], ['realisasi_anggaran'], ['pengeluaran']];
    }

    public function test_excel_laba_rugi_memuat_angka_yang_benar(): void // KF-036
    {
        Storage::fake('local');
        $this->siapkanData();

        $status = $this->jalankan('laba_rugi');
        $buku = IOFactory::load(Storage::disk('local')->path($status['xlsx']));

        $ringkasan = $buku->getSheetByName('Laba Rugi');
        $this->assertSame('Kegiatan', $ringkasan->getCell('A1')->getValue());
        $this->assertSame('Seminar Gizi Atlet', $ringkasan->getCell('A2')->getValue());
        $this->assertEquals(4000000, $ringkasan->getCell('B2')->getValue()); // pendapatan sponsor diakui
        $this->assertEquals(4000000, $ringkasan->getCell('C2')->getValue()); // total beban
        $this->assertEquals(0, $ringkasan->getCell('D2')->getValue());       // laba/rugi
        $this->assertEquals(6000000, $ringkasan->getCell('E2')->getValue()); // dana di muka
        $this->assertSame('KONSOLIDASI', $ringkasan->getCell('A3')->getValue());

        $rincian = $buku->getSheetByName('Rincian Beban');
        $this->assertEquals(4000000, $rincian->getCell('D2')->getValue());
    }

    public function test_unduh_hanya_oleh_peminta_dan_format_valid(): void
    {
        Storage::fake('local');
        $this->siapkanData();
        $peminta = $this->pengguna(Peran::Utama);
        $lain = $this->pengguna(Peran::Utama);

        Cache::put(GenerateLaporanJob::kunciCache(self::TOKEN), ['status' => 'menunggu', 'pemilik' => $peminta->id_user, 'jenis' => 'laba_rugi'], now()->addDay());
        GenerateLaporanJob::dispatchSync(self::TOKEN, 'laba_rugi', ['dari' => '2026-11-01', 'sampai' => '2026-11-30'], $peminta->id_user);

        $this->actingAs($peminta)->get(route('laporan.unduh', [self::TOKEN, 'pdf']))
            ->assertOk()->assertHeader('content-disposition');
        $this->actingAs($peminta)->get(route('laporan.unduh', [self::TOKEN, 'xlsx']))->assertOk();
        $this->actingAs($lain)->get(route('laporan.unduh', [self::TOKEN, 'pdf']))->assertNotFound();
        $this->actingAs($peminta)->get('/laporan/'.self::TOKEN.'/unduh/exe')->assertNotFound();
    }

    public function test_unduh_sebelum_selesai_ditolak(): void
    {
        $utama = $this->pengguna(Peran::Utama);
        Cache::put(GenerateLaporanJob::kunciCache(self::TOKEN), ['status' => 'menunggu', 'pemilik' => $utama->id_user], now()->addDay());

        $this->actingAs($utama)->get(route('laporan.unduh', [self::TOKEN, 'pdf']))->assertStatus(409);
    }

    public function test_halaman_laporan_menyusun_dan_menampilkan_hasil(): void
    {
        Storage::fake('local');
        $this->siapkanData();
        $utama = $this->pengguna(Peran::Utama);

        Livewire::actingAs($utama)->test(Halaman::class)
            ->set('jenis', 'laba_rugi')
            ->set('dari', '2026-11-01')
            ->set('sampai', '2026-11-30')
            ->call('susun')
            ->assertHasNoErrors()
            ->assertSee('Laporan Laba Rugi')          // antrean "sync" pada pengujian
            ->assertSee('Rp4.000.000')
            ->assertSee('Konsolidasi')
            ->assertSee('Excel')
            ->assertSee('PDF');
    }

    public function test_akun_perkiraan_tampil_di_atas_jenis_laporan_lalu_hilang_saat_susun(): void
    {
        Storage::fake('local');
        $this->siapkanData(); // membuat akun 5-KON
        $utama = $this->pengguna(Peran::Utama);

        $halaman = Livewire::actingAs($utama)->test(Halaman::class);

        // Sebelum disusun: daftar akun tampil, dan berada SEBELUM "Jenis laporan".
        $halaman->assertSeeLivewire(DaftarAkun::class)
            ->assertSeeInOrder(['Akun Perkiraan', 'Jenis laporan'])
            ->assertSee('Tambah Akun');

        // Sesudah "Susun Laporan": daftar akun hilang, tersedia tombol untuk menampilkannya lagi.
        $halaman->set('dari', '2026-11-01')->set('sampai', '2026-11-30')->call('susun')
            ->assertSet('akunTerlihat', false)
            ->assertDontSeeLivewire(DaftarAkun::class)
            ->assertDontSee('Tambah Akun')
            ->assertSee('Tampilkan Akun Perkiraan');

        $halaman->call('tampilkanAkun')->assertSeeLivewire(DaftarAkun::class);
    }

    public function test_akun_tetap_tampil_bila_susun_laporan_gagal_validasi(): void
    {
        Livewire::actingAs($this->pengguna(Peran::Utama))->test(Halaman::class)
            ->set('jenis', 'pengeluaran')->set('dari', '2026-11-30')->set('sampai', '2026-11-01')
            ->call('susun')
            ->assertHasErrors(['sampai'])
            ->assertSet('akunTerlihat', true)
            ->assertDontSee('Tampilkan Akun Perkiraan'); // daftar akun masih terpasang, bukan tombol pemulihan
    }

    public function test_halaman_laporan_memvalidasi_periode(): void
    {
        Livewire::actingAs($this->pengguna(Peran::Utama))->test(Halaman::class)
            ->set('jenis', 'pengeluaran')
            ->set('dari', '2026-11-30')
            ->set('sampai', '2026-11-01')
            ->call('susun')
            ->assertHasErrors(['sampai']);
    }

    public function test_cabang_tidak_dapat_membuka_halaman_laporan(): void
    {
        $this->actingAs($this->pengguna(Peran::Cabang))->get(route('laporan.halaman'))->assertForbidden();
    }
}
