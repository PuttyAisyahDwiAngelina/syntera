<?php

namespace App\Models;

use App\Enums\KegiatanStatus;
use App\Enums\RabStatus;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PengajuanRab extends Model
{
    protected $table = 'pengajuan_rab';

    protected $primaryKey = 'id_rab';

    protected $fillable = [
        'id_kegiatan', 'id_user', 'versi', 'status', 'catatan_utama',
        'id_penyetuju', 'tgl_diajukan', 'tgl_keputusan',
    ];

    protected function casts(): array
    {
        return [
            'versi' => 'integer',
            'status' => RabStatus::class,
            'tgl_diajukan' => 'datetime',
            'tgl_keputusan' => 'datetime',
        ];
    }

    /**
     * Pagar domain lapis model (pertahanan berlapis; Policy + transaksi tetap ada di Tahap 2).
     */
    protected static function booted(): void
    {
        static::saving(function (self $rab) {
            // AB-03: penyetuju tidak boleh sama dengan pengaju.
            if ($rab->id_penyetuju !== null && (int) $rab->id_penyetuju === (int) $rab->id_user) {
                throw new DomainException('Penyetuju RAB tidak boleh sama dengan pengaju (AB-03).');
            }
        });

        static::updating(function (self $rab) {
            // AB-02: RAB yang sudah disetujui terkunci.
            if ($rab->getOriginal('status') === RabStatus::Disetujui) {
                throw new DomainException('RAB yang sudah disetujui tidak dapat diubah (AB-02).');
            }
        });

        static::deleting(function (self $rab) {
            if ($rab->status === RabStatus::Disetujui) {
                throw new DomainException('RAB yang sudah disetujui tidak dapat dihapus (AB-02).');
            }
        });
    }

    /**
     * Status untuk ditampilkan: seluruh RAB milik kegiatan yang dibatalkan tampil "Dibatalkan", termasuk RAB yang
     * sudah disetujui atau ditolak. Data status aslinya tidak diubah (RAB disetujui tetap terkunci, AB-02).
     */
    public function getStatusTampilAttribute(): RabStatus
    {
        return $this->kegiatan?->status === KegiatanStatus::Dibatalkan ? RabStatus::Dibatalkan : $this->status;
    }

    /** Apakah RAB ini milik kegiatan yang sudah dibatalkan. */
    public function kegiatanDibatalkan(): bool
    {
        return $this->kegiatan?->status === KegiatanStatus::Dibatalkan;
    }

    // ---- Relasi ----

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(Kegiatan::class, 'id_kegiatan', 'id_kegiatan');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_penyetuju', 'id_user');
    }

    public function rincian(): HasMany
    {
        return $this->hasMany(RincianRab::class, 'id_rab', 'id_rab')->orderBy('no_rincian');
    }

    /** Baris view v_total_rab. */
    public function ringkasanTotal(): HasOne
    {
        return $this->hasOne(VTotalRab::class, 'id_rab', 'id_rab');
    }

    // ---- Scope ----

    public function scopeDraf(Builder $query): Builder
    {
        return $query->where('status', RabStatus::Draf->value);
    }

    public function scopeDiajukan(Builder $query): Builder
    {
        return $query->where('status', RabStatus::Diajukan->value);
    }

    public function scopePerluRevisi(Builder $query): Builder
    {
        return $query->where('status', RabStatus::PerluRevisi->value);
    }

    public function scopeDisetujui(Builder $query): Builder
    {
        return $query->where('status', RabStatus::Disetujui->value);
    }

    /** Hanya versi tertinggi per kegiatan (versi lama yang sudah direvisi tidak lagi dianggap "aktif"). */
    public function scopeVersiTerbaru(Builder $query): Builder
    {
        return $query->whereRaw(
            'pengajuan_rab.versi = (select max(v.versi) from pengajuan_rab as v where v.id_kegiatan = pengajuan_rab.id_kegiatan)'
        );
    }

    // ---- Helper ----

    public function adalahVersiTerbaru(): bool
    {
        return $this->versi === (int) static::query()->where('id_kegiatan', $this->id_kegiatan)->max('versi');
    }

    /** KF-010: total RAB = jumlah seluruh subtotal rincian. */
    public function getTotalRabAttribute(): float
    {
        return round((float) $this->rincian()->sum('subtotal'), 2);
    }

    /** AB-04: sisa anggaran satu kategori pada RAB ini = anggaran kategori - realisasi pengeluaran. */
    public function sisaPerKategori(int $idKategori): float
    {
        $rincianKategori = $this->rincian()->where('id_kategori', $idKategori);

        $anggaran = (float) (clone $rincianKategori)->sum('subtotal');

        $realisasi = (float) RealisasiRab::query()
            ->where('id_rab', $this->id_rab)
            ->whereIn('no_rincian', (clone $rincianKategori)->reorder()->select('no_rincian'))
            ->sum('jumlah_realisasi');

        return round($anggaran - $realisasi, 2);
    }
}
