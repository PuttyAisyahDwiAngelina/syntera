<?php

namespace App\Services;

use App\Models\JejakAudit;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * AK-02 / KB-05: setiap keputusan dicatat (siapa, kapan, keputusan, nilai lama dan baru).
 * Dipanggil di dalam transaksi pemanggil, sehingga audit ikut ter-rollback bila transaksi gagal.
 */
class AuditService
{
    /**
     * @param  array<string, mixed>|null  $lama
     * @param  array<string, mixed>|null  $baru
     */
    public function catat(?User $user, string $aksi, Model $objek, ?array $lama, ?array $baru, ?string $keterangan = null): JejakAudit
    {
        return JejakAudit::create([
            'id_user' => $user?->id_user,
            'aksi' => $aksi,
            'objek_tipe' => class_basename($objek),
            'objek_id' => (string) $objek->getKey(),
            'nilai_lama' => $lama,
            'nilai_baru' => $baru,
            'keterangan' => $keterangan,
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }
}
