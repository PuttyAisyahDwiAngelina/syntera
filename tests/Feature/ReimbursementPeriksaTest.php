<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Livewire\Reimbursement\Daftar;
use App\Models\Kegiatan;
use App\Models\PengajuanRab;
use App\Models\Reimbursement;
use App\Models\User;
use App\Services\ReimbursementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

/** Utama memeriksa rincian pengajuan reimbursement (klik nama kegiatan; tanpa tombol terpisah) sebelum menyetujui atau menolak. */
class ReimbursementPeriksaTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private User $cabang;

    private User $utama;

    private Kegiatan $kegiatan;

    private PengajuanRab $rab;

    private Reimbursement $reimbursement;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->cabang = $this->pengguna(Peran::Cabang);
        $this->utama = $this->pengguna(Peran::Utama);
        $this->kegiatan = $this->kegiatan();
        $this->rab = $this->rabDisetujui($this->kegiatan, $this->cabang, $this->utama, [
            $this->baris($this->kategori(), 'Konsumsi peserta', 1, 3000000),
        ]);

        $this->reimbursement = app(ReimbursementService::class)->ajukan($this->cabang, [
            'id_kegiatan' => $this->kegiatan->id_kegiatan,
            'nama_bank' => 'Bank Mandiri',
            'no_rekening' => '1230009876543',
            'atas_nama' => 'Dimas',
            'detail' => [[
                'id_rab' => $this->rab->id_rab,
                'no_rincian' => 1,
                'jumlah' => 1000000,
                'keterangan' => 'Konsumsi hari pertama',
                'bukti' => UploadedFile::fake()->image('bukti.jpg'),
            ]],
        ]);
    }

    public function test_rincian_tidak_tampil_sebelum_diperiksa_dan_keputusan_ada_di_dalam_rincian(): void
    {
        Livewire::actingAs($this->utama)->test(Daftar::class)
            ->assertDontSee('>Periksa</button>', false)
            ->assertDontSee('Konsumsi hari pertama')
            ->assertDontSee('1230009876543')
            ->call('periksa', $this->reimbursement->id_reimbursement)
            ->assertSee('Konsumsi hari pertama')
            ->assertSee('Konsumsi peserta')
            ->assertSee('Bank Mandiri')
            ->assertSee('1230009876543')
            ->assertSee('Lihat bukti')
            ->assertSee('Setujui')
            ->assertSee('Tolak')
            ->call('periksa', $this->reimbursement->id_reimbursement)
            ->assertDontSee('Konsumsi hari pertama');
    }

    public function test_utama_dapat_menyetujui_setelah_memeriksa(): void
    {
        Livewire::actingAs($this->utama)->test(Daftar::class)
            ->call('periksa', $this->reimbursement->id_reimbursement)
            ->call('setujui', $this->reimbursement->id_reimbursement);

        $this->assertSame('disetujui', $this->reimbursement->fresh()->status->value);
    }

    public function test_bukti_hanya_dapat_dilihat_utama_dan_pengaju(): void
    {
        $detail = $this->reimbursement->detail()->first();
        $url = route('reimbursement.bukti', [$this->reimbursement->id_reimbursement, $detail->id_rab, $detail->no_rincian]);

        $this->actingAs($this->utama)->get($url)->assertOk();
        $this->actingAs($this->cabang)->get($url)->assertOk();
        $this->actingAs($this->pengguna(Peran::Cabang))->getJson($url)->assertForbidden();
    }

    public function test_rab_utama_hanya_punya_tombol_setujui_dan_revisi(): void
    {
        $v = $this->rabDiajukan();

        $this->actingAs($this->utama)->get(route('rab.detail', $v))
            ->assertOk()
            ->assertSee('Setujui')
            ->assertSee('>Revisi</button>', false)
            ->assertDontSee('>Tolak</button>', false)
            ->assertDontSee('>Kembalikan</button>', false);
    }

    public function test_verifikasi_rab_utama_berbentuk_breakdown_tanpa_tombol_periksa(): void
    {
        $v = $this->rabDiajukan();

        \Livewire\Livewire::actingAs($this->utama)->test(\App\Livewire\Rab\Daftar::class)
            ->assertSee('Kegiatan Lain')
            ->assertDontSee('>Periksa</a>', false)
            ->assertDontSee('>Buka</a>', false)
            ->assertDontSee('Cetak')   // rincian belum dibuka
            ->call('periksa', $v->id_rab)
            ->assertSee('Cetak')
            ->assertSee('Pos anggaran')
            ->assertSee('>Revisi</button>', false)
            ->assertSee('Setujui')
            ->assertDontSee('>Tolak</button>', false)
            ->call('periksa', $v->id_rab)
            ->assertDontSee('Pos anggaran');
    }

    public function test_utama_menyetujui_rab_dari_breakdown_dan_revisi_wajib_catatan(): void
    {
        $v = $this->rabDiajukan();

        \Livewire\Livewire::actingAs($this->utama)->test(\App\Livewire\Rab\Daftar::class)
            ->call('periksa', $v->id_rab)
            ->set('catatan', '')
            ->call('putuskan', $v->id_rab, 'kembalikan')
            ->assertHasErrors('catatan')
            ->set('catatan', 'Turunkan harga cetak.')
            ->call('putuskan', $v->id_rab, 'kembalikan');

        $this->assertSame('perlu_revisi', $v->fresh()->status->value);
        $this->assertSame('Turunkan harga cetak.', $v->fresh()->catatan_utama);
    }

    public function test_utama_menyetujui_rab_langsung_dari_breakdown(): void
    {
        $v = $this->rabDiajukan();

        \Livewire\Livewire::actingAs($this->utama)->test(\App\Livewire\Rab\Daftar::class)
            ->call('periksa', $v->id_rab)
            ->call('putuskan', $v->id_rab, 'setujui');

        $this->assertSame('disetujui', $v->fresh()->status->value);
    }

    private function rabDiajukan(): PengajuanRab
    {
        $kegiatan = $this->kegiatan(['nama_kegiatan' => 'Kegiatan Lain']);

        $service = app(\App\Services\RabService::class);
        $rab = $service->buat($this->cabang, $kegiatan->id_kegiatan, [$this->baris($this->kategori('CTK', 'Cetak'), 'Cetak', 1, 500000)]);
        $service->ajukan($this->cabang, $rab);

        return $rab->fresh();
    }
}
