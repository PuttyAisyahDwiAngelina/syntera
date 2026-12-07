<?php

namespace App\Services;

use App\Exports\LaporanExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

/** Menulis berkas Excel dan PDF dari hasil laporan (dipanggil di dalam GenerateLaporanJob; AE-02). */
class LaporanExporter
{
    public const JUDUL = [
        'laba_rugi' => 'Laporan Laba Rugi',
        'realisasi_anggaran' => 'Laporan Realisasi Anggaran',
        'pengeluaran' => 'Laporan Pengeluaran dan Reimbursement',
    ];

    /**
     * @param  array<string, mixed>  $hasil
     * @return array{xlsx:string,pdf:string}
     */
    public function tulis(string $token, array $hasil): array
    {
        $xlsx = "laporan/{$token}.xlsx";
        $pdf = "laporan/{$token}.pdf";

        Excel::store(LaporanExport::dari($hasil), $xlsx, 'local');
        Storage::disk('local')->put($pdf, $this->pdf($hasil));

        return ['xlsx' => $xlsx, 'pdf' => $pdf];
    }

    /** @param  array<string, mixed>  $hasil */
    public function pdf(array $hasil): string
    {
        return Pdf::loadView('laporan.pdf', [
            'hasil' => $hasil,
            'judul' => self::JUDUL[$hasil['jenis']],
        ])
            // Subsetting menanam hanya glyph yang dipakai: berkas jauh lebih kecil (±1,2 MB -> puluhan KB).
            ->setOption(['enable_font_subsetting' => true])
            ->setPaper('a4', $hasil['jenis'] === 'pengeluaran' ? 'landscape' : 'portrait')
            ->output();
    }

    /** Nama berkas unduhan yang ramah pengguna. */
    public static function namaBerkas(array $hasil, string $ekstensi): string
    {
        $dasar = str_replace('_', '-', $hasil['jenis']);
        $periode = isset($hasil['periode']) ? '-'.$hasil['periode']['dari'].'_sd_'.$hasil['periode']['sampai'] : '-'.now()->toDateString();

        return "syntera-{$dasar}{$periode}.{$ekstensi}";
    }
}
