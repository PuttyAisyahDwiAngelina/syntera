<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Exceptions\AturanBisnisException;
use App\Models\Pengeluaran;
use App\Services\PengeluaranService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class PengeluaranTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_pengeluaran_melebihi_sisa_anggaran_pos_ditolak(): void // KF-020, AB-04
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan();
        $vendor = $this->vendor();
        $this->rabDisetujui($kegiatan, $cabang, $this->pengguna(Peran::Utama), [
            $this->baris($this->kategori('KON', 'Konsumsi'), 'Konsumsi', 1, 2000000),
        ]);

        $service = app(PengeluaranService::class);
        $data = fn (int $jumlah) => [
            'id_kegiatan' => $kegiatan->id_kegiatan,
            'id_vendor' => $vendor->id_vendor,
            'tgl_bayar' => '2026-11-10',
            'total_pengeluaran' => $jumlah,
            'deskripsi' => 'Konsumsi',
            'alokasi' => [['no_rincian' => 1, 'jumlah' => $jumlah]],
        ];

        $service->catat($cabang, $data(1000000)); // sisa pos menjadi Rp1.000.000

        try {
            $service->catat($cabang, $data(1500000)); // melebihi Rp500.000
            $this->fail('Seharusnya ditolak karena melebihi sisa anggaran.');
        } catch (AturanBisnisException $e) {
            $this->assertStringContainsString('Melebihi sisa anggaran pos Rp500.000', $e->getMessage());
            $this->assertSame('AB-04', $e->kode);
        }

        $this->assertSame(1, Pengeluaran::count()); // yang ditolak tidak tersimpan
    }

    public function test_pengeluaran_tepat_sebesar_sisa_diterima(): void // AB-04 batas
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan();
        $this->rabDisetujui($kegiatan, $cabang, $this->pengguna(Peran::Utama), [
            $this->baris($this->kategori(), 'Konsumsi', 1, 2000000),
        ]);

        $p = app(PengeluaranService::class)->catat($cabang, [
            'id_kegiatan' => $kegiatan->id_kegiatan,
            'id_vendor' => $this->vendor()->id_vendor,
            'tgl_bayar' => '2026-11-10',
            'total_pengeluaran' => 2000000,
            'deskripsi' => 'Konsumsi penuh',
            'alokasi' => [['no_rincian' => 1, 'jumlah' => 2000000]],
        ]);

        $this->assertSame('2000000.00', (string) $p->total_pengeluaran);
    }

    public function test_pengeluaran_tanpa_rab_disetujui_ditolak(): void // AB-04
    {
        $this->expectException(AturanBisnisException::class);

        app(PengeluaranService::class)->catat($this->pengguna(Peran::Cabang), [
            'id_kegiatan' => $this->kegiatan()->id_kegiatan,
            'id_vendor' => $this->vendor()->id_vendor,
            'tgl_bayar' => '2026-11-10',
            'total_pengeluaran' => 100000,
            'deskripsi' => 'Tanpa RAB',
            'alokasi' => [['no_rincian' => 1, 'jumlah' => 100000]],
        ]);
    }

    public function test_total_alokasi_harus_sama_dengan_total_pengeluaran(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan();
        $this->rabDisetujui($kegiatan, $cabang, $this->pengguna(Peran::Utama), [
            $this->baris($this->kategori(), 'Konsumsi', 1, 2000000),
        ]);

        $this->expectException(AturanBisnisException::class);

        app(PengeluaranService::class)->catat($cabang, [
            'id_kegiatan' => $kegiatan->id_kegiatan,
            'id_vendor' => $this->vendor()->id_vendor,
            'tgl_bayar' => '2026-11-10',
            'total_pengeluaran' => 500000,
            'deskripsi' => 'Tidak seimbang',
            'alokasi' => [['no_rincian' => 1, 'jumlah' => 400000]],
        ]);
    }

    public function test_endpoint_pengeluaran_hanya_untuk_cabang(): void
    {
        $this->actingAs($this->pengguna(Peran::Utama))
            ->postJson(route('pengeluaran.store'), [])
            ->assertForbidden();
    }
}
