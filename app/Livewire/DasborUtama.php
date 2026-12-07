<?php

namespace App\Livewire;

use App\Enums\RabStatus;
use App\Models\Kegiatan;
use App\Models\PenerimaanDanaSponsor;
use App\Models\PengajuanRab;
use App\Models\Pengeluaran;
use App\Models\Reimbursement;
use App\Models\Sponsor;
use App\Services\LaporanService;
use App\Support\StatistikBulanan;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Dasbor bendahara/pengurus Utama: antrean verifikasi, posisi kas dari dana sponsor, dan peringatan keterlambatan.
 *
 * Definisi angka (disepakati dengan pemilik sistem pada rancangan dasbor):
 *  - Saldo Kas Berjalan = total dana sponsor diterima - total pengeluaran terealisasi. Ini perkiraan berbasis data
 *    SYNTERA; sistem tidak terhubung ke rekening bank (BT-03).
 *  - Dana Sponsor Masuk dan kedua grafik memakai tahun berjalan.
 */
#[Title('Dashboard Verifikasi & Keuangan')]
class DasborUtama extends Component
{
    /** RAB diajukan lebih lama dari ini dianggap tertunda. */
    public const HARI_RAB_TERTUNDA = 3;

    /** Pengajuan reimbursement aktif lebih lama dari ini dianggap menunggu lama. */
    public const HARI_REIMBURSEMENT_LAMA = 5;

    /** @return array<string, string> */
    public function getListeners(): array
    {
        return [
            'echo-private:utama,.rab.status-berubah' => '$refresh',
            'echo-private:utama,.reimbursement.status-berubah' => '$refresh',
        ];
    }

    public function render(LaporanService $laporan): View
    {
        $tahun = now()->year;

        $sponsorMasukTahunIni = (float) PenerimaanDanaSponsor::query()->whereYear('tgl_terima', $tahun)->sum('jumlah_diterima');
        $totalSponsorMasuk = (float) PenerimaanDanaSponsor::query()->sum('jumlah_diterima');
        $totalPengeluaran = (float) Pengeluaran::query()->sum('total_pengeluaran');

        $melebihiAnggaran = collect($laporan->realisasiAnggaran()['kegiatan'])
            ->filter(fn (array $k) => $k['total_sisa'] < 0)
            ->count();

        $rabTertunda = PengajuanRab::query()
            ->where('status', RabStatus::Diajukan->value)
            ->where('tgl_diajukan', '<=', now()->subDays(self::HARI_RAB_TERTUNDA))
            ->count();

        return view('livewire.dasbor-utama', [
            'statistik' => [
                'rabMenunggu' => PengajuanRab::query()->where('status', RabStatus::Diajukan->value)->count(),
                'sponsorAktif' => Sponsor::query()
                    ->whereHas('penerimaanDana.kegiatan', fn ($q) => $q->aktif())
                    ->count(),
                'sponsorMasuk' => $sponsorMasukTahunIni,
                'reimbursementDiproses' => (float) Reimbursement::query()->aktif()->sum('total_diajukan'),
                'saldoKas' => round($totalSponsorMasuk - $totalPengeluaran, 2),
                'rabDitolakBulanIni' => PengajuanRab::query()
                    ->where('status', RabStatus::Ditolak->value)
                    ->whereBetween('tgl_keputusan', [now()->startOfMonth(), now()->endOfMonth()])
                    ->count(),
                'reimbursementLama' => Reimbursement::query()->aktif()
                    ->where('tgl_diajukan', '<=', now()->subDays(self::HARI_REIMBURSEMENT_LAMA))->count(),
                'melebihiAnggaran' => $melebihiAnggaran,
            ],
            'grafikPengeluaran' => StatistikBulanan::jumlahPerBulan(Pengeluaran::query(), 'tgl_bayar', 'total_pengeluaran'),
            'grafikSponsor' => StatistikBulanan::jumlahPerBulan(PenerimaanDanaSponsor::query(), 'tgl_terima', 'jumlah_diterima'),
            'tahun' => $tahun,
            'rabTertunda' => $rabTertunda,
            'menungguPencairan' => Reimbursement::query()->menungguPencairan()->count(),
            'hariRabTertunda' => self::HARI_RAB_TERTUNDA,
        ]);
    }
}
