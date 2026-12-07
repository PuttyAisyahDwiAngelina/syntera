<?php

namespace App\Support;

use Illuminate\Contracts\Database\Eloquent\Builder as BuilderContract;
use Illuminate\Support\Facades\DB;

/** Agregasi per bulan (Jan–Des) pada tahun berjalan untuk grafik dasbor. */
class StatistikBulanan
{
    /**
     * @param  BuilderContract|\Illuminate\Database\Eloquent\Builder  $query
     * @return list<float>  12 nilai, indeks 0 = Januari
     */
    public static function jumlahPerBulan($query, string $kolomTanggal, string $kolomNilai, ?int $tahun = null): array
    {
        $baris = $query->whereYear($kolomTanggal, $tahun ?? now()->year)
            ->select(DB::raw("MONTH({$kolomTanggal}) as bulan"), DB::raw("SUM({$kolomNilai}) as total"))
            ->groupBy('bulan')
            ->pluck('total', 'bulan');

        return array_map(fn (int $bulan) => round((float) ($baris[$bulan] ?? 0), 2), range(1, 12));
    }
}
