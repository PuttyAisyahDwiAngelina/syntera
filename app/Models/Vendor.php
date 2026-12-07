<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    protected $table = 'vendor';

    protected $primaryKey = 'id_vendor';

    protected $fillable = ['nama_vendor', 'alamat'];

    public function telepon(): HasMany
    {
        return $this->hasMany(TeleponVendor::class, 'id_vendor', 'id_vendor');
    }

    public function pengeluaran(): HasMany
    {
        return $this->hasMany(Pengeluaran::class, 'id_vendor', 'id_vendor');
    }

    public function invoice(): HasMany
    {
        return $this->hasMany(Invoice::class, 'id_vendor', 'id_vendor');
    }
}
