<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriAnggaran extends Model
{
    protected $table = 'kategori_anggaran';

    protected $primaryKey = 'id_kategori';

    protected $fillable = ['id_akun', 'kode_kategori', 'nama_kategori'];

    public function akun(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_akun', 'id_akun');
    }

    public function rincianRab(): HasMany
    {
        return $this->hasMany(RincianRab::class, 'id_kategori', 'id_kategori');
    }
}
