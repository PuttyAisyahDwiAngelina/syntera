<?php

namespace App\Models;

use App\Enums\TipeAkun;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Akun extends Model
{
    protected $table = 'akun';

    protected $primaryKey = 'id_akun';

    protected $fillable = ['kode_akun', 'nama_akun', 'tipe'];

    protected function casts(): array
    {
        return ['tipe' => TipeAkun::class];
    }

    public function kategoriAnggaran(): HasMany
    {
        return $this->hasMany(KategoriAnggaran::class, 'id_akun', 'id_akun');
    }
}
