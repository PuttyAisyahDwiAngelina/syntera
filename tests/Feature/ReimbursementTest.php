<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Enums\ReimbursementStatus;
use App\Exceptions\AturanBisnisException;
use App\Models\Kegiatan;
use App\Models\PengajuanRab;
use App\Models\Reimbursement;
use App\Models\User;
use App\Services\ReimbursementService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class ReimbursementTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private User $dimas;

    private User $rina;

    private User $budi;

    private Kegiatan $kegiatan;

    private PengajuanRab $rab;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->dimas = $this->pengguna(Peran::Cabang);
        $this->rina = $this->pengguna(Peran::Utama);
        $this->budi = $this->pengguna(Peran::Utama);
        $this->kegiatan = $this->kegiatan();
        $this->rab = $this->rabDisetujui($this->kegiatan, $this->dimas, $this->rina, [
            $this->baris($this->kategori(), 'Konsumsi', 1, 3000000),
        ]);
    }

    private function data(int $jumlah = 1000000): array
    {
        return [
            'id_kegiatan' => $this->kegiatan->id_kegiatan,
            'nama_bank' => 'Bank Mandiri',
            'no_rekening' => '1230009876543',
            'atas_nama' => 'Dimas',
            'detail' => [[
                'id_rab' => $this->rab->id_rab,
                'no_rincian' => 1,
                'jumlah' => $jumlah,
                'keterangan' => 'Konsumsi hari pertama',
                'bukti' => UploadedFile::fake()->image('bukti.jpg'),
            ]],
        ];
    }

    public function test_pengajuan_kedua_saat_masih_aktif_ditolak(): void // KF-030, AB-08
    {
        $service = app(ReimbursementService::class);
        $service->ajukan($this->dimas, $this->data());

        try {
            $service->ajukan($this->dimas, $this->data(500000));
            $this->fail('Seharusnya ditolak karena masih ada pengajuan aktif.');
        } catch (AturanBisnisException $e) {
            $this->assertSame('AB-08', $e->kode);
        }

        $this->assertSame(1, Reimbursement::count());
    }

    public function test_pengajuan_baru_diizinkan_setelah_yang_lama_dicairkan(): void // AB-08
    {
        $service = app(ReimbursementService::class);
        $r = $service->ajukan($this->dimas, $this->data());
        $service->putuskan($this->rina, $r, 'setujui');
        $service->cairkan($this->budi, $r, 'TRF-001');

        $baru = $service->ajukan($this->dimas, $this->data(500000));

        $this->assertSame(ReimbursementStatus::Diajukan, $baru->status);
        $this->assertSame(2, Reimbursement::count());
    }

    public function test_penyetuju_boleh_mencairkan_dana_yang_sama(): void // KF-034 (keputusan pemilik: satu Utama cukup)
    {
        $service = app(ReimbursementService::class);
        $r = $service->ajukan($this->dimas, $this->data());
        $service->putuskan($this->rina, $r, 'setujui');

        $dicairkan = $service->cairkan($this->rina, $r, 'TRF-001');

        $this->assertSame(ReimbursementStatus::Dicairkan, $dicairkan->status);
        $this->assertSame($this->rina->id_user, $dicairkan->id_penyetuju);
        $this->assertSame($this->rina->id_user, $dicairkan->id_pencair);
    }

    public function test_pencairan_tanpa_persetujuan_ditolak_oleh_model_dan_database(): void
    {
        $r = app(ReimbursementService::class)->ajukan($this->dimas, $this->data());

        // Guard model.
        try {
            $r->update(['status' => ReimbursementStatus::Dicairkan, 'id_pencair' => $this->rina->id_user]);
            $this->fail('Seharusnya ditolak model.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('persetujuan', $e->getMessage());
        }

        // Constraint database (melewati model).
        $this->expectException(\Illuminate\Database\QueryException::class);
        \Illuminate\Support\Facades\DB::table('reimbursement')->where('id_reimbursement', $r->id_reimbursement)
            ->update(['status' => 'dicairkan', 'id_pencair' => $this->rina->id_user]);
    }

    public function test_pengguna_lain_dapat_mencairkan_dana(): void
    {
        $service = app(ReimbursementService::class);
        $r = $service->ajukan($this->dimas, $this->data());
        $service->putuskan($this->rina, $r, 'setujui');

        $dicairkan = $service->cairkan($this->budi, $r, 'TRF-001');

        $this->assertSame(ReimbursementStatus::Dicairkan, $dicairkan->status);
        $this->assertSame($this->budi->id_user, $dicairkan->id_pencair);
        $this->assertNotNull($dicairkan->tgl_dicairkan);
    }

    public function test_pencairan_ganda_ditolak(): void // idempotent transition guard
    {
        $service = app(ReimbursementService::class);
        $r = $service->ajukan($this->dimas, $this->data());
        $service->putuskan($this->rina, $r, 'setujui');
        $service->cairkan($this->budi, $r, 'TRF-001');

        $this->expectException(AturanBisnisException::class);
        $service->cairkan($this->pengguna(Peran::Utama), $r, 'TRF-002');
    }

    public function test_pencairan_sebelum_disetujui_ditolak(): void
    {
        $r = app(ReimbursementService::class)->ajukan($this->dimas, $this->data());

        $this->expectException(AturanBisnisException::class);
        app(ReimbursementService::class)->cairkan($this->budi, $r, 'TRF-001');
    }

    public function test_penolakan_wajib_beralasan(): void // KF-033
    {
        $r = app(ReimbursementService::class)->ajukan($this->dimas, $this->data());

        $this->expectException(AturanBisnisException::class);
        app(ReimbursementService::class)->putuskan($this->rina, $r, 'tolak', null);
    }

    public function test_rincian_dari_kegiatan_lain_ditolak(): void
    {
        $lain = $this->kegiatan(['nama_kegiatan' => 'Kegiatan Lain']);
        $data = $this->data();
        $data['id_kegiatan'] = $lain->id_kegiatan; // rincian milik RAB kegiatan pertama

        $this->expectException(AturanBisnisException::class);
        app(ReimbursementService::class)->ajukan($this->dimas, $data);
    }

    public function test_cabang_tidak_dapat_menyetujui_lewat_endpoint(): void
    {
        $r = app(ReimbursementService::class)->ajukan($this->dimas, $this->data());

        $this->actingAs($this->dimas)
            ->postJson(route('reimbursement.putuskan', $r), ['keputusan' => 'setujui'])
            ->assertForbidden();
    }

    public function test_endpoint_pencairan_hanya_untuk_utama_dan_penyetuju_boleh_mencairkan(): void
    {
        $service = app(ReimbursementService::class);
        $r = $service->ajukan($this->dimas, $this->data());
        $service->putuskan($this->rina, $r, 'setujui');

        // Cabang tetap tidak berwenang mencairkan.
        $this->actingAs($this->dimas)
            ->postJson(route('reimbursement.cairkan', $r), ['no_bukti_pencairan' => 'TRF-001'])
            ->assertForbidden();

        // Penyetuju (Utama) yang sama boleh mencairkan.
        $this->actingAs($this->rina)
            ->postJson(route('reimbursement.cairkan', $r), ['no_bukti_pencairan' => 'TRF-001'])
            ->assertOk()
            ->assertJsonPath('data.status', 'dicairkan');
    }

    public function test_cabang_hanya_melihat_reimbursement_miliknya(): void // KF-031
    {
        app(ReimbursementService::class)->ajukan($this->dimas, $this->data());

        $this->actingAs($this->dimas)->getJson(route('reimbursement.index'))->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($this->pengguna(Peran::Cabang))->getJson(route('reimbursement.index'))->assertOk()->assertJsonCount(0, 'data');
    }
}
