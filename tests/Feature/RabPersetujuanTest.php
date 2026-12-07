<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Enums\RabStatus;
use App\Exceptions\AturanBisnisException;
use App\Models\JejakAudit;
use App\Models\PengajuanRab;
use App\Services\RabService;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class RabPersetujuanTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private function rincianEnamSetengahJuta(): array
    {
        $kon = $this->kategori('KON', 'Konsumsi');
        $ctk = $this->kategori('CTK', 'Cetak');
        $swa = $this->kategori('SWA', 'Sewa');

        // KF-010: Rp2.000.000 + Rp1.500.000 + Rp3.000.000 = Rp6.500.000
        return [
            $this->baris($kon, 'Konsumsi', 40, 50000),
            $this->baris($ctk, 'Cetak', 1, 1500000),
            $this->baris($swa, 'Sewa', 1, 3000000),
        ];
    }

    public function test_total_rab_dihitung_otomatis_dari_rincian(): void // KF-010
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $rab = app(RabService::class)->buat($cabang, $this->kegiatan()->id_kegiatan, $this->rincianEnamSetengahJuta());

        $this->assertSame(6500000.0, $rab->total_rab);
        $this->assertSame('6500000.00', (string) $rab->ringkasanTotal->total_rab); // view v_total_rab
        $this->assertSame(RabStatus::Draf, $rab->status);
    }

    public function test_penyetuju_tidak_boleh_sama_dengan_pengaju(): void // KF-015, AB-03
    {
        $dimas = $this->pengguna(Peran::Cabang, Peran::Utama); // memegang dua peran
        $service = app(RabService::class);
        $rab = $service->buat($dimas, $this->kegiatan()->id_kegiatan, $this->rincianEnamSetengahJuta());
        $service->ajukan($dimas, $rab);

        $this->expectException(AuthorizationException::class);
        $this->expectExceptionMessage('tidak boleh sama dengan pengaju');

        try {
            $service->putuskan($dimas, $rab, 'setujui');
        } finally {
            $this->assertSame(RabStatus::Diajukan, $rab->fresh()->status);
        }
    }

    public function test_utama_menyetujui_dan_rab_menjadi_terkunci(): void // AB-02
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $utama = $this->pengguna(Peran::Utama);
        $rab = $this->rabDisetujui($this->kegiatan(), $cabang, $utama, $this->rincianEnamSetengahJuta());

        $this->assertSame(RabStatus::Disetujui, $rab->status);
        $this->assertSame($utama->id_user, $rab->id_penyetuju);

        $this->expectException(DomainException::class);
        $rab->update(['catatan_utama' => 'ubah setelah disetujui']);
    }

    public function test_rincian_rab_disetujui_tidak_dapat_diubah(): void // AB-02
    {
        $rab = $this->rabDisetujui($this->kegiatan(), $this->pengguna(Peran::Cabang), $this->pengguna(Peran::Utama), $this->rincianEnamSetengahJuta());

        $this->expectException(DomainException::class);
        $rab->rincian()->first()->update(['harga_satuan' => 1]);
    }

    public function test_persetujuan_ganda_ditolak_idempotent(): void // transition guard
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $utama1 = $this->pengguna(Peran::Utama);
        $utama2 = $this->pengguna(Peran::Utama);
        $rab = $this->rabDisetujui($this->kegiatan(), $cabang, $utama1, $this->rincianEnamSetengahJuta());

        $this->expectException(AturanBisnisException::class);
        app(RabService::class)->putuskan($utama2, $rab, 'setujui');
    }

    public function test_revisi_membuat_versi_baru_dan_versi_lama_tetap_ada(): void // KF-012, AB-01
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $utama = $this->pengguna(Peran::Utama);
        $service = app(RabService::class);
        $kegiatan = $this->kegiatan(['nama_kegiatan' => 'Workshop Fotografi Produk']);

        $v1 = $service->buat($cabang, $kegiatan->id_kegiatan, $this->rincianEnamSetengahJuta());
        $service->ajukan($cabang, $v1);
        $service->putuskan($utama, $v1, 'kembalikan', 'Mohon sesuaikan honorarium.');

        $rincianBaru = $this->rincianEnamSetengahJuta();
        $rincianBaru[0]['harga_satuan'] = 60000; // 40 x 60.000 = 2.400.000 -> total 6.900.000
        $v2 = $service->revisi($cabang, $v1->fresh(), $rincianBaru);

        $this->assertSame(2, $v2->versi);
        $this->assertSame(6900000.0, $v2->total_rab);
        $this->assertSame(RabStatus::PerluRevisi, $v1->fresh()->status);
        $this->assertSame(6500000.0, $v1->fresh()->total_rab); // versi 1 tidak tertimpa
        $this->assertSame(2, PengajuanRab::where('id_kegiatan', $kegiatan->id_kegiatan)->count());
    }

    public function test_menolak_wajib_disertai_catatan(): void // KF-014
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $utama = $this->pengguna(Peran::Utama);
        $service = app(RabService::class);
        $rab = $service->buat($cabang, $this->kegiatan()->id_kegiatan, $this->rincianEnamSetengahJuta());
        $service->ajukan($cabang, $rab);

        $this->expectException(AturanBisnisException::class);
        $service->putuskan($utama, $rab, 'tolak', null);
    }

    public function test_keputusan_tercatat_di_jejak_audit(): void // AK-02, KB-05
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $utama = $this->pengguna(Peran::Utama);
        $rab = $this->rabDisetujui($this->kegiatan(), $cabang, $utama, $this->rincianEnamSetengahJuta());

        $audit = JejakAudit::where('aksi', 'rab.disetujui')->where('objek_id', (string) $rab->id_rab)->first();

        $this->assertNotNull($audit);
        $this->assertSame($utama->id_user, $audit->id_user);
        $this->assertSame('diajukan', $audit->nilai_lama['status']);
        $this->assertSame('disetujui', $audit->nilai_baru['status']);
    }

    public function test_endpoint_putuskan_hanya_untuk_utama(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $rab = app(RabService::class)->buat($cabang, $this->kegiatan()->id_kegiatan, $this->rincianEnamSetengahJuta());
        app(RabService::class)->ajukan($cabang, $rab);

        $this->actingAs($cabang)
            ->postJson(route('rab.putuskan', $rab), ['keputusan' => 'setujui'])
            ->assertForbidden();
    }

    public function test_endpoint_menegakkan_pemisahan_tugas_di_server(): void // AB-03 lewat HTTP
    {
        $dimas = $this->pengguna(Peran::Cabang, Peran::Utama);
        $rab = app(RabService::class)->buat($dimas, $this->kegiatan()->id_kegiatan, $this->rincianEnamSetengahJuta());
        app(RabService::class)->ajukan($dimas, $rab);

        $this->actingAs($dimas)
            ->postJson(route('rab.putuskan', $rab), ['keputusan' => 'setujui'])
            ->assertForbidden()
            ->assertJsonPath('pesan', 'Penyetuju RAB tidak boleh sama dengan pengaju (AB-03).');
    }

    public function test_endpoint_menyusun_dan_mengajukan_rab(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan();

        $id = $this->actingAs($cabang)
            ->postJson(route('rab.store'), ['id_kegiatan' => $kegiatan->id_kegiatan, 'rincian' => $this->rincianEnamSetengahJuta()])
            ->assertCreated()
            ->json('data.id_rab');

        $this->actingAs($cabang)->postJson(route('rab.ajukan', $id))->assertOk()->assertJsonPath('data.status', 'diajukan');

        $this->actingAs($this->pengguna(Peran::Utama))
            ->getJson(route('rab.index', ['status' => 'diajukan']))
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }
}
