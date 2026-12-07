<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** Pemformat tampilan (rupiah, tanggal Indonesia). */
class Format
{
    public static function rupiah(float|int|string|null $nilai, bool $spasi = false): string
    {
        $angka = (float) $nilai;

        return ($angka < 0 ? '-' : '').'Rp'.($spasi ? ' ' : '').number_format(abs($angka), 0, ',', '.');
    }

    /** Ringkas untuk sumbu grafik: 1.500.000 -> "1,5 jt", 2.500 -> "2,5 rb". */
    public static function ringkas(float|int $nilai): string
    {
        $angka = abs((float) $nilai);

        [$bagi, $satuan] = match (true) {
            $angka >= 1_000_000_000 => [1_000_000_000, ' M'],
            $angka >= 1_000_000 => [1_000_000, ' jt'],
            $angka >= 1_000 => [1_000, ' rb'],
            default => [1, ''],
        };

        $hasil = rtrim(rtrim(number_format($nilai / $bagi, 1, ',', '.'), '0'), ',');

        return $hasil.$satuan;
    }

    public static function tanggal(?CarbonInterface $tanggal, string $format = 'd M Y'): string
    {
        return $tanggal?->translatedFormat($format) ?? '—';
    }
}
