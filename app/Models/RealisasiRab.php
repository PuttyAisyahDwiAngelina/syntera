<?php

namespace App\Models;

use App\Models\Concerns\HasCompositeKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RealisasiRab extends Model
{
    use HasCompositeKey;

    protected $table = 'realisasi_rab';

    protected $primaryKey = 'id_pengeluaran';

    protected array $compositeKeys = ['id_pengeluaran', 'id_rab', 'no_rincian'];

    public $incrementing = false;

    protected $fillable = ['id_pengeluaran', 'id_rab', 'no_rincian', 'jumlah_realisasi'];

    protected function casts(): array
    {
        return [
            'no_rincian' => 'integer',
            'jumlah_realisasi' => 'decimal:2',
        ];
    }

    public function pengeluaran(): BelongsTo
    {
        return $this->belongsTo(Pengeluaran::class, 'id_pengeluaran', 'id_pengeluaran');
    }

    public function rab(): BelongsTo
    {
        return $this->belongsTo(PengajuanRab::class, 'id_rab', 'id_rab');
    }

    public function getRincianAttribute(): ?RincianRab
    {
        return RincianRab::query()
            ->where('id_rab', $this->id_rab)
            ->where('no_rincian', $this->no_rincian)
            ->first();
    }
}
