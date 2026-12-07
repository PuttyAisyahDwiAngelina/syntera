<?php

namespace App\Enums;

// KF-024, AB-05, AB-06, AB-07, AK-04
enum InvoiceStatus: string
{
    case Menunggu = 'menunggu';
    case Valid = 'valid';
    case TidakValid = 'tidak_valid';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu Konfirmasi',
            self::Valid => 'Valid',
            self::TidakValid => 'Tidak Valid',
        };
    }

    public function warna(): string
    {
        return match ($this) {
            self::Menunggu => 'abu',
            self::Valid => 'hijau',
            self::TidakValid => 'merah',
        };
    }
}
