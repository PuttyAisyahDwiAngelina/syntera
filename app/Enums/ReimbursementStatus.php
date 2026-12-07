<?php

namespace App\Enums;

// KF-030 s.d. KF-034, AB-08
enum ReimbursementStatus: string
{
    case Diajukan = 'diajukan';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';
    case Dicairkan = 'dicairkan';

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Diajukan',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
            self::Dicairkan => 'Dicairkan',
        };
    }

    public function warna(): string
    {
        return match ($this) {
            self::Diajukan => 'biru',
            self::Disetujui => 'emas',
            self::Ditolak => 'merah',
            self::Dicairkan => 'hijau',
        };
    }

    /** AB-08: pengajuan "aktif" = belum final (diajukan atau disetujui tapi belum dicairkan). */
    public function aktif(): bool
    {
        return in_array($this, [self::Diajukan, self::Disetujui], true);
    }

    /** @return list<string> */
    public static function nilaiAktif(): array
    {
        return [self::Diajukan->value, self::Disetujui->value];
    }
}
