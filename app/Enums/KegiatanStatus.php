<?php

namespace App\Enums;

enum KegiatanStatus: string
{
    case Direncanakan = 'direncanakan';
    case Berjalan = 'berjalan';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Direncanakan => 'Direncanakan',
            self::Berjalan => 'Berjalan',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function warna(): string
    {
        return match ($this) {
            self::Direncanakan => 'abu',
            self::Berjalan => 'biru',
            self::Selesai => 'hijau',
            self::Dibatalkan => 'merah',
        };
    }
}
