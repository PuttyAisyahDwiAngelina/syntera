<?php

namespace App\Models;

use App\Models\Concerns\HasCompositeKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailReimbursement extends Model
{
    use HasCompositeKey;

    protected $table = 'detail_reimbursement';

    protected $primaryKey = 'id_reimbursement';

    protected array $compositeKeys = ['id_reimbursement', 'id_rab', 'no_rincian'];

    public $incrementing = false;

    protected $fillable = ['id_reimbursement', 'id_rab', 'no_rincian', 'jumlah', 'keterangan', 'path_bukti'];

    protected function casts(): array
    {
        return [
            'no_rincian' => 'integer',
            'jumlah' => 'decimal:2',
        ];
    }

    public function reimbursement(): BelongsTo
    {
        return $this->belongsTo(Reimbursement::class, 'id_reimbursement', 'id_reimbursement');
    }

    public function rab(): BelongsTo
    {
        return $this->belongsTo(PengajuanRab::class, 'id_rab', 'id_rab');
    }

    /** Rincian RAB terkait (kunci komposit: id_rab + no_rincian). */
    public function getRincianAttribute(): ?RincianRab
    {
        return RincianRab::query()
            ->where('id_rab', $this->id_rab)
            ->where('no_rincian', $this->no_rincian)
            ->first();
    }
}
