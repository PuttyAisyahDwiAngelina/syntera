<?php

namespace App\Exports;

use InvalidArgumentException;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** Mengubah hasil LaporanService (array) menjadi buku kerja Excel. */
class LaporanExport implements WithMultipleSheets
{
    /** @param  list<SheetTabel>  $lembar */
    private function __construct(private readonly array $lembar)
    {
    }

    /** @param  array<string, mixed>  $hasil */
    public static function dari(array $hasil): self
    {
        return new self(match ($hasil['jenis']) {
            'laba_rugi' => self::labaRugi($hasil),
            'realisasi_anggaran' => self::realisasiAnggaran($hasil),
            'pengeluaran' => self::pengeluaran($hasil),
            default => throw new InvalidArgumentException('Jenis laporan tidak dikenal: '.$hasil['jenis']),
        });
    }

    public function sheets(): array
    {
        return $this->lembar;
    }

    /** @return list<SheetTabel> */
    private static function labaRugi(array $hasil): array
    {
        $ringkasan = [];
        $rincian = [];

        foreach ($hasil['kegiatan'] as $k) {
            $ringkasan[] = [$k['nama_kegiatan'], $k['pendapatan_sponsor'], $k['total_beban'], $k['laba_rugi'], $k['dana_sponsor_di_muka']];
            foreach ($k['beban'] as $b) {
                $rincian[] = [$k['nama_kegiatan'], $b['kode_akun'], $b['nama_akun'], $b['jumlah']];
            }
        }

        $konsolidasi = $hasil['konsolidasi'];
        $ringkasan[] = ['KONSOLIDASI', $konsolidasi['pendapatan_sponsor'], $konsolidasi['total_beban'], $konsolidasi['laba_rugi'], $konsolidasi['dana_sponsor_di_muka']];

        return [
            new SheetTabel(
                'Laba Rugi',
                ['Kegiatan', 'Pendapatan Sponsor (diakui)', 'Total Beban', 'Laba/(Rugi)', 'Dana Sponsor Diterima di Muka'],
                $ringkasan,
                ['B', 'C', 'D', 'E'],
                [],
                [count($ringkasan) - 1],
            ),
            new SheetTabel('Rincian Beban', ['Kegiatan', 'Kode Akun', 'Nama Akun', 'Jumlah'], $rincian, ['D']),
        ];
    }

    /** @return list<SheetTabel> */
    private static function realisasiAnggaran(array $hasil): array
    {
        $baris = [];
        $tebal = [];

        foreach ($hasil['kegiatan'] as $k) {
            foreach ($k['rincian'] as $r) {
                $baris[] = [$k['nama_kegiatan'], $r['no_rincian'], $r['uraian'], $r['kategori'], $r['anggaran'], $r['realisasi'], $r['sisa'], $r['persen_realisasi']];
            }
            $persen = $k['total_anggaran'] > 0 ? round($k['total_realisasi'] / $k['total_anggaran'] * 100, 1) : 0;
            $baris[] = [$k['nama_kegiatan'].' — TOTAL', '', '', '', $k['total_anggaran'], $k['total_realisasi'], $k['total_sisa'], $persen];
            $tebal[] = count($baris) - 1;
        }

        return [new SheetTabel(
            'Realisasi Anggaran',
            ['Kegiatan', 'No', 'Uraian', 'Kategori', 'Anggaran', 'Realisasi', 'Sisa', '% Realisasi'],
            $baris,
            ['E', 'F', 'G'],
            ['H'],
            $tebal,
        )];
    }

    /** @return list<SheetTabel> */
    private static function pengeluaran(array $hasil): array
    {
        $pengeluaran = array_map(fn ($p) => [
            $p['tgl_bayar'], $p['kegiatan'], $p['vendor'], $p['deskripsi'], $p['total_pengeluaran'], $p['no_invoice'] ?? '', $p['status_invoice'],
        ], $hasil['pengeluaran']);
        $pengeluaran[] = ['TOTAL', '', '', '', $hasil['total_pengeluaran'], '', ''];

        $reimbursement = array_map(fn ($r) => [
            $r['tgl_diajukan'], $r['kegiatan'], $r['pengaju'], $r['total_diajukan'], $r['status'],
        ], $hasil['reimbursement']);
        $reimbursement[] = ['TOTAL', '', '', $hasil['total_reimbursement'], ''];

        return [
            new SheetTabel('Pengeluaran', ['Tanggal', 'Kegiatan', 'Vendor', 'Deskripsi', 'Total', 'No. Invoice', 'Status Invoice'], $pengeluaran, ['E'], [], [count($pengeluaran) - 1]),
            new SheetTabel('Reimbursement', ['Tanggal Diajukan', 'Kegiatan', 'Pengaju', 'Total Diajukan', 'Status'], $reimbursement, ['D'], [], [count($reimbursement) - 1]),
        ];
    }
}
