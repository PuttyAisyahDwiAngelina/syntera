<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pengeluaran extends Model
{
    protected $table = 'pengeluaran';

    protected $primaryKey = 'id_pengeluaran';

    protected $fillable = [
        'id_kegiatan', 'id_vendor', 'id_user', 'tgl_bayar', 'total_pengeluaran', 'deskripsi',
        'invoice_diterima', 'tgl_invoice_diterima',
    ];

    protected function casts(): array
    {
        return [
            'tgl_bayar' => 'date',
            'total_pengeluaran' => 'decimal:2',
            'invoice_diterima' => 'boolean',
            'tgl_invoice_diterima' => 'date',
        ];
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(Kegiatan::class, 'id_kegiatan', 'id_kegiatan');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'id_vendor', 'id_vendor');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class, 'id_pengeluaran', 'id_pengeluaran');
    }

    /** Pivot N:N ke rincian RAB (direalisasikan). */
    public function realisasi(): HasMany
    {
        return $this->hasMany(RealisasiRab::class, 'id_pengeluaran', 'id_pengeluaran');
    }

    /** Pengeluaran yang belum punya invoice VALID: yang invoicenya tidak valid tetap muncul agar bisa diinput ulang. */
    public function scopeBelumBerinvoice(Builder $query): Builder
    {
        return $query->whereDoesntHave('invoice', fn (Builder $q) => $q->where('status_verifikasi', \App\Enums\InvoiceStatus::Valid->value));
    }

    public function scopeUntukKegiatan(Builder $query, int $idKegiatan): Builder
    {
        return $query->where('id_kegiatan', $idKegiatan);
    }
}
