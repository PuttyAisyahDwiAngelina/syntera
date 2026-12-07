<?php

namespace App\Models;

use App\Enums\ReimbursementStatus;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reimbursement extends Model
{
    protected $table = 'reimbursement';

    protected $primaryKey = 'id_reimbursement';

    protected $fillable = [
        'id_kegiatan', 'id_user', 'total_diajukan', 'status', 'alasan_penolakan',
        'nama_bank', 'no_rekening', 'atas_nama',
        'id_penyetuju', 'tgl_diajukan', 'tgl_keputusan',
        'id_pencair', 'tgl_dicairkan', 'no_bukti_pencairan',
    ];

    protected $hidden = ['no_rekening'];

    protected function casts(): array
    {
        return [
            'total_diajukan' => 'decimal:2',
            'status' => ReimbursementStatus::class,
            'tgl_diajukan' => 'datetime',
            'tgl_keputusan' => 'datetime',
            'tgl_dicairkan' => 'datetime',
            'no_rekening' => 'encrypted',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $r) {
            // Pencairan wajib didahului persetujuan. Penyetuju boleh sama dengan pencair (keputusan pemilik).
            if ($r->id_pencair !== null && $r->id_penyetuju === null) {
                throw new DomainException('Pencairan memerlukan persetujuan terlebih dahulu.');
            }
        });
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

    public function pencair(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pencair', 'id_user');
    }

    /** Pivot N:N ke rincian RAB (composite key, sehingga dimodelkan sebagai hasMany pivot). */
    public function detail(): HasMany
    {
        return $this->hasMany(DetailReimbursement::class, 'id_reimbursement', 'id_reimbursement');
    }

    // ---- Scope ----

    public function scopeDiajukan(Builder $query): Builder
    {
        return $query->where('status', ReimbursementStatus::Diajukan->value);
    }

    public function scopeDisetujui(Builder $query): Builder
    {
        return $query->where('status', ReimbursementStatus::Disetujui->value);
    }

    public function scopeDicairkan(Builder $query): Builder
    {
        return $query->where('status', ReimbursementStatus::Dicairkan->value);
    }

    /** AB-08: pengajuan aktif = diajukan atau disetujui (belum dicairkan/ditolak). */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status', ReimbursementStatus::nilaiAktif());
    }

    /** Disetujui dan menunggu pencairan oleh pengguna lain. */
    public function scopeMenungguPencairan(Builder $query): Builder
    {
        return $query->disetujui()->whereNull('id_pencair');
    }
}
