<?php

namespace App\Enums;

// KF-050, KF-040 (liabilitas), KF-041 (pendapatan)
enum TipeAkun: string
{
    case Aset = 'aset';
    case Liabilitas = 'liabilitas';
    case Pendapatan = 'pendapatan';
    case Beban = 'beban';

    public function label(): string
    {
        return match ($this) {
            self::Aset => 'Aset',
            self::Liabilitas => 'Liabilitas',
            self::Pendapatan => 'Pendapatan',
            self::Beban => 'Beban',
        };
    }
}
