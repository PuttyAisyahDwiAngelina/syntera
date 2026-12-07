<?php

namespace App\Models;

use App\Enums\RabStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Model baca-saja untuk view v_total_rab. */
class VTotalRab extends Model
{
    protected $table = 'v_total_rab';

    protected $primaryKey = 'id_rab';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'versi' => 'integer',
            'status' => RabStatus::class,
            'total_rab' => 'decimal:2',
        ];
    }

    public function rab(): BelongsTo
    {
        return $this->belongsTo(PengajuanRab::class, 'id_rab', 'id_rab');
    }
}
