<?php

namespace App\Services;

use App\Models\Kegiatan;
use App\Models\Pengeluaran;
use App\Models\Reimbursement;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Penyusun data laporan (KF-035, KF-036). Menghasilkan array murni agar dapat diserialisasi oleh Queue Job
 * dan, pada Tahap 4, diekspor ke Excel/PDF tanpa menghitung ulang.
 */
class LaporanService
{
    public function __construct(private readonly SponsorService $sponsor)
    {
    }

    /**
     * Laporan laba rugi per kegiatan dan konsolidasi.
     * Pendapatan sponsor periode = pengakuan kumulatif (akhir periode) - pengakuan kumulatif (sebelum periode).
     *
     * @return array<string, mixed>
     */
    public function labaRugi(Carbon $dari, Carbon $sampai, ?int $idKegiatan = null): array
    {
        $sebelum = $dari->copy()->subDay();
        $baris = [];
        $totalPendapatan = 0.0;
        $totalBeban = 0.0;

        foreach ($this->kegiatan($idKegiatan) as $kegiatan) {
            $pendapatan = round(
                $this->sponsor->pengakuan($kegiatan, $sampai)['pendapatan_diakui']
                - $this->sponsor->pengakuan($kegiatan, $sebelum)['pendapatan_diakui'],
                2
            );

            $beban = $this->bebanPerAkun($kegiatan->id_kegiatan, $dari, $sampai);
            $jumlahBeban = round((float) collect($beban)->sum('jumlah'), 2);

            $baris[] = [
                'id_kegiatan' => $kegiatan->id_kegiatan,
                'nama_kegiatan' => $kegiatan->nama_kegiatan,
                'pendapatan_sponsor' => $pendapatan,
                'beban' => $beban,
                'total_beban' => $jumlahBeban,
                'laba_rugi' => round($pendapatan - $jumlahBeban, 2),
                'dana_sponsor_di_muka' => $this->sponsor->pengakuan($kegiatan, $sampai)['dana_diterima_di_muka'],
            ];

            $totalPendapatan += $pendapatan;
            $totalBeban += $jumlahBeban;
        }

        return [
            'jenis' => 'laba_rugi',
            'periode' => ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString()],
            'kegiatan' => $baris,
            'konsolidasi' => [
                'pendapatan_sponsor' => round($totalPendapatan, 2),
                'total_beban' => round($totalBeban, 2),
                'laba_rugi' => round($totalPendapatan - $totalBeban, 2),
                'dana_sponsor_di_muka' => round((float) collect($baris)->sum('dana_sponsor_di_muka'), 2),
            ],
        ];
    }

    /**
     * Realisasi anggaran: anggaran RAB disetujui vs realisasi pengeluaran per rincian.
     *
     * @return array<string, mixed>
     */
    public function realisasiAnggaran(?int $idKegiatan = null): array
    {
        $rows = DB::table('rincian_rab as d')
            ->join('pengajuan_rab as r', 'r.id_rab', '=', 'd.id_rab')
            ->join('kategori_anggaran as k', 'k.id_kategori', '=', 'd.id_kategori')
            ->leftJoin('realisasi_rab as rr', function ($join) {
                $join->on('rr.id_rab', '=', 'd.id_rab')->on('rr.no_rincian', '=', 'd.no_rincian');
            })
            ->where('r.status', 'disetujui')
            ->when($idKegiatan, fn ($q) => $q->where('r.id_kegiatan', $idKegiatan))
            ->groupBy('r.id_kegiatan', 'd.id_rab', 'd.no_rincian', 'd.uraian', 'd.subtotal', 'k.nama_kategori')
            ->orderBy('r.id_kegiatan')
            ->orderBy('d.no_rincian')
            ->selectRaw('r.id_kegiatan, d.no_rincian, d.uraian, k.nama_kategori, d.subtotal AS anggaran, COALESCE(SUM(rr.jumlah_realisasi), 0) AS realisasi')
            ->get()
            ->groupBy('id_kegiatan');

        $hasil = [];
        foreach ($this->kegiatan($idKegiatan) as $kegiatan) {
            if (! $rows->has($kegiatan->id_kegiatan)) {
                continue;
            }

            $rincian = $rows[$kegiatan->id_kegiatan]->map(function ($row) {
                $anggaran = (float) $row->anggaran;
                $realisasi = (float) $row->realisasi;

                return [
                    'no_rincian' => (int) $row->no_rincian,
                    'uraian' => $row->uraian,
                    'kategori' => $row->nama_kategori,
                    'anggaran' => round($anggaran, 2),
                    'realisasi' => round($realisasi, 2),
                    'sisa' => round($anggaran - $realisasi, 2),
                    'persen_realisasi' => $anggaran > 0 ? round($realisasi / $anggaran * 100, 1) : 0.0,
                ];
            })->values();

            $anggaran = round((float) $rincian->sum('anggaran'), 2);
            $realisasi = round((float) $rincian->sum('realisasi'), 2);

            $hasil[] = [
                'id_kegiatan' => $kegiatan->id_kegiatan,
                'nama_kegiatan' => $kegiatan->nama_kegiatan,
                'rincian' => $rincian->all(),
                'total_anggaran' => $anggaran,
                'total_realisasi' => $realisasi,
                'total_sisa' => round($anggaran - $realisasi, 2),
            ];
        }

        return ['jenis' => 'realisasi_anggaran', 'kegiatan' => $hasil];
    }

    /**
     * Laporan pengeluaran dan reimbursement dalam periode.
     *
     * @return array<string, mixed>
     */
    public function pengeluaran(Carbon $dari, Carbon $sampai, ?int $idKegiatan = null): array
    {
        $pengeluaran = Pengeluaran::query()
            ->with(['kegiatan:id_kegiatan,nama_kegiatan', 'vendor:id_vendor,nama_vendor', 'invoice'])
            ->whereBetween('tgl_bayar', [$dari->toDateString(), $sampai->toDateString()])
            ->when($idKegiatan, fn ($q) => $q->where('id_kegiatan', $idKegiatan))
            ->orderBy('tgl_bayar')
            ->get()
            ->map(fn (Pengeluaran $p) => [
                'id_pengeluaran' => $p->id_pengeluaran,
                'tgl_bayar' => $p->tgl_bayar->toDateString(),
                'kegiatan' => $p->kegiatan->nama_kegiatan,
                'vendor' => $p->vendor->nama_vendor,
                'deskripsi' => $p->deskripsi,
                'total_pengeluaran' => round((float) $p->total_pengeluaran, 2),
                'no_invoice' => $p->invoice?->no_invoice,
                'status_invoice' => $p->invoice?->status_verifikasi->label() ?? 'Belum ada invoice',
            ])->all();

        $reimbursement = Reimbursement::query()
            ->with(['kegiatan:id_kegiatan,nama_kegiatan', 'pengaju:id_user,nama_lengkap'])
            ->whereBetween('tgl_diajukan', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])
            ->when($idKegiatan, fn ($q) => $q->where('id_kegiatan', $idKegiatan))
            ->orderBy('tgl_diajukan')
            ->get()
            ->map(fn (Reimbursement $r) => [
                'id_reimbursement' => $r->id_reimbursement,
                'tgl_diajukan' => $r->tgl_diajukan->toDateString(),
                'kegiatan' => $r->kegiatan->nama_kegiatan,
                'pengaju' => $r->pengaju->nama_lengkap,
                'total_diajukan' => round((float) $r->total_diajukan, 2),
                'status' => $r->status->label(),
            ])->all();

        return [
            'jenis' => 'pengeluaran',
            'periode' => ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString()],
            'pengeluaran' => $pengeluaran,
            'total_pengeluaran' => round((float) collect($pengeluaran)->sum('total_pengeluaran'), 2),
            'reimbursement' => $reimbursement,
            'total_reimbursement' => round((float) collect($reimbursement)->sum('total_diajukan'), 2),
        ];
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, Kegiatan> */
    private function kegiatan(?int $idKegiatan)
    {
        return Kegiatan::query()
            ->when($idKegiatan, fn ($q) => $q->where('id_kegiatan', $idKegiatan))
            ->orderBy('tgl_mulai')
            ->get();
    }

    /** @return list<array{kode_akun:string,nama_akun:string,jumlah:float}> */
    private function bebanPerAkun(int $idKegiatan, Carbon $dari, Carbon $sampai): array
    {
        return DB::table('realisasi_rab as rr')
            ->join('pengeluaran as p', 'p.id_pengeluaran', '=', 'rr.id_pengeluaran')
            ->join('rincian_rab as d', function ($join) {
                $join->on('d.id_rab', '=', 'rr.id_rab')->on('d.no_rincian', '=', 'rr.no_rincian');
            })
            ->join('kategori_anggaran as k', 'k.id_kategori', '=', 'd.id_kategori')
            ->join('akun as a', 'a.id_akun', '=', 'k.id_akun')
            ->where('p.id_kegiatan', $idKegiatan)
            ->whereBetween('p.tgl_bayar', [$dari->toDateString(), $sampai->toDateString()])
            ->groupBy('a.kode_akun', 'a.nama_akun')
            ->orderBy('a.kode_akun')
            ->selectRaw('a.kode_akun, a.nama_akun, SUM(rr.jumlah_realisasi) AS jumlah')
            ->get()
            ->map(fn ($row) => [
                'kode_akun' => $row->kode_akun,
                'nama_akun' => $row->nama_akun,
                'jumlah' => round((float) $row->jumlah, 2),
            ])
            ->all();
    }
}
