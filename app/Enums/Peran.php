<?php

namespace App\Enums;

/** Nama peran spatie/laravel-permission (bab 4 PRD). */
enum Peran: string
{
    case Cabang = 'Cabang';
    case Utama = 'Utama';

    public function label(): string
    {
        return match ($this) {
            self::Cabang => 'Kantor Cabang',
            self::Utama => 'Kantor Utama',
        };
    }
}
