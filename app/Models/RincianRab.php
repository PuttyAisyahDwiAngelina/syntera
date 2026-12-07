<?php

namespace App\Models;

use App\Models\Concerns\HasCompositeKey;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Entitas lemah dari PengajuanRab. `subtotal` adalah kolom turunan (stored generated) — jangan diisi manual.
 */
class RincianRab extends Model
{
    use HasCompositeKey;

    protected $table = 'rincian_rab';

    protected $primaryKey = 'id_rab';

    protected array $compositeKeys = ['id_rab', 'no_rincian'];

    public $incrementing = false;

    protected $fillable = [
        'id_rab', 'no_rincian', 'id_kategori', 'uraian', 'kuantitas', 'satuan', 'harga_satuan',
    ];

    protected function casts(): array
    {
        return [
            'no_rincian' => 'integer',
            'kuantitas' => 'decimal:2',
            'harga_satuan' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        // AB-02: rincian RAB yang sudah disetujui tidak boleh ditambah/diubah/dihapus.
        $jaga = function (self $rincian) {
            $rab = PengajuanRab::query()->find($rincian->id_rab);
            if ($rab !== null && $rab->status->terkunci()) {
                throw new DomainException('Rincian RAB yang sudah disetujui terkunci (AB-02).');
            }
        };

        static::saving($jaga);
        static::deleting($jaga);
    }

    public function rab(): BelongsTo
    {
        return $this->belongsTo(PengajuanRab::class, 'id_rab', 'id_rab');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriAnggaran::class, 'id_kategori', 'id_kategori');
    }

    public function realisasi(): HasMany
    {
        return $this->hasMany(RealisasiRab::class, 'id_rab', 'id_rab')
            ->where('no_rincian', $this->no_rincian);
    }

    public function detailReimbursement(): HasMany
    {
        return $this->hasMany(DetailReimbursement::class, 'id_rab', 'id_rab')
            ->where('no_rincian', $this->no_rincian);
    }

    /** Sisa anggaran rincian ini = subtotal - total realisasi pengeluaran. */
    public function getSisaAnggaranAttribute(): float
    {
        $terpakai = (float) RealisasiRab::query()
            ->where('id_rab', $this->id_rab)
            ->where('no_rincian', $this->no_rincian)
            ->sum('jumlah_realisasi');

        return round((float) $this->subtotal - $terpakai, 2);
    }
}
