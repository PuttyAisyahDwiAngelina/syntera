<?php

namespace App\Enums;

// KF-011, KF-012, KF-014, KF-015, AB-02
enum RabStatus: string
{
    case Draf = 'draf';
    case Diajukan = 'diajukan';
    case PerluRevisi = 'perlu_revisi';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';
    /** Dihentikan otomatis karena kegiatannya dibatalkan; tidak dapat direvisi atau diajukan lagi. */
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::Diajukan => 'Diajukan',
            self::PerluRevisi => 'Perlu Revisi',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /** Kunci warna badge pada design system SYNTERA (dipetakan ke kelas Tailwind di Tahap 3). */
    public function warna(): string
    {
        return match ($this) {
            self::Draf => 'abu',
            self::Diajukan => 'biru',
            self::PerluRevisi => 'emas',
            self::Disetujui => 'hijau',
            self::Ditolak => 'merah',
            self::Dibatalkan => 'abu',
        };
    }

    /** AB-02: RAB disetujui terkunci dari perubahan. */
    public function terkunci(): bool
    {
        return $this === self::Disetujui;
    }

    /** Status di mana Cabang masih boleh mengubah rincian. */
    public function dapatDiedit(): bool
    {
        return in_array($this, [self::Draf, self::PerluRevisi], true);
    }
}
