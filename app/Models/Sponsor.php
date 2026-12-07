<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sponsor extends Model
{
    protected $table = 'sponsor';

    protected $primaryKey = 'id_sponsor';

    protected $fillable = ['nama_sponsor', 'alamat'];

    public function telepon(): HasMany
    {
        return $this->hasMany(TeleponSponsor::class, 'id_sponsor', 'id_sponsor');
    }

    public function penerimaanDana(): HasMany
    {
        return $this->hasMany(PenerimaanDanaSponsor::class, 'id_sponsor', 'id_sponsor');
    }
}
