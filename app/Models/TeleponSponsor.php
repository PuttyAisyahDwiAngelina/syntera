<?php

namespace App\Models;

use App\Models\Concerns\HasCompositeKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeleponSponsor extends Model
{
    use HasCompositeKey;

    protected $table = 'telepon_sponsor';

    protected $primaryKey = 'id_sponsor';

    protected array $compositeKeys = ['id_sponsor', 'no_telp'];

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['id_sponsor', 'no_telp'];

    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(Sponsor::class, 'id_sponsor', 'id_sponsor');
    }
}
