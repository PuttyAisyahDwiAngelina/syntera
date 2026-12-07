<?php

namespace App\Services;

use App\Enums\KegiatanStatus;
use App\Models\Kegiatan;
use Illuminate\Support\Facades\DB;

/**
 * Mengubah status kegiatan menjadi "Selesai" secara otomatis setelah tanggal selesainya lewat
 * (pergantian hari setelah pukul 23.59 pada tanggal selesai). Kegiatan yang dibatalkan tidak disentuh.
 */
class StatusKegiatanOtomatis
{
    public function __construct(private readonly AuditService $audit)
    {
    }

    /** @return int jumlah kegiatan yang diubah menjadi Selesai */
    public function jalankan(): int
    {
        $hariIni = now()->toDateString();

        $kandidat = Kegiatan::query()
            ->whereIn('status', [KegiatanStatus::Direncanakan->value, KegiatanStatus::Berjalan->value])
            ->whereDate('tgl_selesai', '<', $hariIni)
            ->get();

        foreach ($kandidat as $kegiatan) {
            DB::transaction(function () use ($kegiatan) {
                $terkini = Kegiatan::query()->lockForUpdate()->find($kegiatan->id_kegiatan);

                // Cek ulang di dalam kunci: status bisa saja sudah diubah (mis. dibatalkan) sejak dibaca.
                if ($terkini === null || ! in_array($terkini->status, [KegiatanStatus::Direncanakan, KegiatanStatus::Berjalan], true)) {
                    return;
                }

                $lama = $terkini->status->value;
                $terkini->update(['status' => KegiatanStatus::Selesai]);
                $this->audit->catat(null, 'kegiatan.selesai_otomatis', $terkini, ['status' => $lama], ['status' => 'selesai'], 'Tanggal selesai kegiatan sudah lewat');
            });
        }

        return $kandidat->count();
    }
}
