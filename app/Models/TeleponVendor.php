<?php

namespace App\Models;

use App\Models\Concerns\HasCompositeKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeleponVendor extends Model
{
    use HasCompositeKey;

    protected $table = 'telepon_vendor';

    protected $primaryKey = 'id_vendor';

    protected array $compositeKeys = ['id_vendor', 'no_telp'];

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['id_vendor', 'no_telp'];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'id_vendor', 'id_vendor');
    }
}
