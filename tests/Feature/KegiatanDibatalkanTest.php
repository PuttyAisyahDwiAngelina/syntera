<?php

namespace Tests\Feature;

use App\Enums\KegiatanStatus;
use App\Enums\Peran;
use App\Enums\RabStatus;
use App\Exceptions\AturanBisnisException;
use App\Livewire\Master\DataKegiatan;
use App\Services\MasterDataService;
use App\Services\PengeluaranService;
use App\Services\RabService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

/** Status kegiatan "Dibatalkan": RAB yang belum disetujui dihentikan otomatis dan tidak dapat direvisi lagi. */
class KegiatanDibatalkanTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private function rabDiajukan(): array
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan();
        $service = app(RabService::class);
        $rab = $service->buat($cabang, $kegiatan->id_kegiatan, [$this->baris($this->kategori(), 'Konsumsi', 1, 1000000)]);
        $service->ajukan($cabang, $rab);

        return [$cabang, $kegiatan, $rab->fresh()];
    }

    public function test_membatalkan_kegiatan_menghentikan_rab_yang_belum_disetujui(): void
    {
        [$cabang, $kegiatan, $rab] = $this->rabDiajukan();

        $hasil = app(MasterDataService::class)->ubahStatusKegiatan($cabang, $kegiatan, 'dibatalkan');

        $this->assertSame(1, $hasil['rab_dihentikan']);
        $this->assertSame(KegiatanStatus::Dibatalkan, $kegiatan->fresh()->status);
        $this->assertSame(RabStatus::Dibatalkan, $rab->fresh()->status);
    }

    public function test_rab_dibatalkan_tidak_dapat_direvisi_diajukan_atau_diputuskan(): void
    {
        [$cabang, $kegiatan, $rab] = $this->rabDiajukan();
        $utama = $this->pengguna(Peran::Utama);
        app(MasterDataService::class)->ubahStatusKegiatan($cabang, $kegiatan, 'dibatalkan');

        $this->assertFalse(Gate::forUser($cabang)->allows('ubah', $rab->fresh()));
        $this->assertFalse(Gate::forUser($cabang)->allows('revisi', $rab->fresh()));
        $this->assertFalse(Gate::forUser($cabang)->allows('ajukan', $rab->fresh()));
        $this->assertFalse(Gate::forUser($utama)->allows('putuskan', $rab->fresh()));

        $this->expectException(AturanBisnisException::class);
        app(RabService::class)->putuskan($utama, $rab->fresh(), 'setujui');
    }

    public function test_pembatalan_bersifat_final(): void
    {
        [$cabang, $kegiatan] = $this->rabDiajukan();
        $layanan = app(MasterDataService::class);
        $layanan->ubahStatusKegiatan($cabang, $kegiatan, 'dibatalkan');

        $this->expectException(AturanBisnisException::class);
        $layanan->ubahStatusKegiatan($cabang, $kegiatan->fresh(), 'berjalan');
    }

    public function test_kegiatan_dibatalkan_tidak_menerima_rab_baru_pengeluaran_atau_reimbursement(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan(['status' => KegiatanStatus::Dibatalkan]);

        try {
            app(RabService::class)->buat($cabang, $kegiatan->id_kegiatan, [$this->baris($this->kategori(), 'Konsumsi', 1, 1000)]);
            $this->fail('RAB baru seharusnya ditolak.');
        } catch (AturanBisnisException $e) {
            $this->assertStringContainsString('dibatalkan', $e->getMessage());
        }

        $this->expectException(AturanBisnisException::class);
        app(PengeluaranService::class)->catat($cabang, [
            'id_kegiatan' => $kegiatan->id_kegiatan,
            'id_vendor' => $this->vendor()->id_vendor,
            'tgl_bayar' => '2026-11-10',
            'total_pengeluaran' => 1000,
            'deskripsi' => 'X',
            'alokasi' => [['no_rincian' => 1, 'jumlah' => 1000]],
        ]);
    }

    public function test_rab_yang_sudah_disetujui_tetap_terkunci_saat_kegiatan_dibatalkan(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan();
        $rab = $this->rabDisetujui($kegiatan, $cabang, $this->pengguna(Peran::Utama), [$this->baris($this->kategori(), 'Konsumsi', 1, 1000000)]);

        $hasil = app(MasterDataService::class)->ubahStatusKegiatan($cabang, $kegiatan, 'dibatalkan');

        $this->assertSame(0, $hasil['rab_dihentikan']);
        $this->assertSame(RabStatus::Disetujui, $rab->fresh()->status);
    }

    public function test_dropdown_status_pada_daftar_mengubah_status_kegiatan(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan();

        Livewire::actingAs($cabang)->test(DataKegiatan::class)
            ->assertSee('Dibatalkan')
            ->call('ubahStatus', $kegiatan->id_kegiatan, 'selesai');

        $this->assertSame(KegiatanStatus::Selesai, $kegiatan->fresh()->status);
    }

    public function test_rab_kegiatan_batal_tampil_dibatalkan_termasuk_yang_sudah_disetujui(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan(['nama_kegiatan' => 'Kegiatan Batal']);
        $rab = $this->rabDisetujui($kegiatan, $cabang, $this->pengguna(Peran::Utama), [$this->baris($this->kategori(), 'Konsumsi', 1, 1000000)]);
        app(MasterDataService::class)->ubahStatusKegiatan($cabang, $kegiatan, 'dibatalkan');

        $this->assertSame(RabStatus::Disetujui, $rab->fresh()->status);        // data asli tidak berubah
        $this->assertSame(RabStatus::Dibatalkan, $rab->fresh()->status_tampil); // tampilan: Dibatalkan

        Livewire::actingAs($cabang)->test(\App\Livewire\Rab\Daftar::class)
            ->assertSee('Kegiatan Batal')
            ->assertSee('Kegiatan dibatalkan')
            ->assertSee('Dibatalkan');

        $this->actingAs($cabang)->get(route('rab.detail', $rab))->assertOk()->assertSee('Kegiatan ini dibatalkan');
    }

    public function test_filter_status_dibatalkan_memuat_rab_kegiatan_batal_dan_filter_lain_tidak(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan(['nama_kegiatan' => 'Kegiatan Batal']);
        $this->rabDisetujui($kegiatan, $cabang, $this->pengguna(Peran::Utama), [$this->baris($this->kategori(), 'Konsumsi', 1, 1000000)]);
        app(MasterDataService::class)->ubahStatusKegiatan($cabang, $kegiatan, 'dibatalkan');

        Livewire::actingAs($cabang)->test(\App\Livewire\Rab\Daftar::class)
            ->set('status', 'dibatalkan')->assertSee('Kegiatan Batal')
            ->set('status', 'disetujui')->assertDontSee('Kegiatan Batal');
    }

    public function test_hanya_pengguna_berwenang_yang_dapat_mengubah_status(): void
    {
        $kegiatan = $this->kegiatan();
        $tanpaPeran = $this->pengguna();

        $this->expectException(AuthorizationException::class);
        app(MasterDataService::class)->ubahStatusKegiatan($tanpaPeran, $kegiatan, 'selesai');
    }
}
