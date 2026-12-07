<?php

namespace App\Models;

use App\Enums\Peran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasRoles, Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'id_user';

    protected $fillable = ['nama_lengkap', 'email', 'password', 'is_aktif', 'menunggu_persetujuan'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_aktif' => 'boolean',
            'menunggu_persetujuan' => 'boolean',
        ];
    }

    /** Kompatibilitas dengan komponen bawaan yang membaca $user->name. */
    public function getNameAttribute(): string
    {
        return $this->nama_lengkap;
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_aktif', true);
    }

    public function isCabang(): bool
    {
        return $this->hasRole(Peran::Cabang->value);
    }

    public function isUtama(): bool
    {
        return $this->hasRole(Peran::Utama->value);
    }

    public function rabDiajukan(): HasMany
    {
        return $this->hasMany(PengajuanRab::class, 'id_user', 'id_user');
    }

    public function rabDiputuskan(): HasMany
    {
        return $this->hasMany(PengajuanRab::class, 'id_penyetuju', 'id_user');
    }

    public function reimbursementDiajukan(): HasMany
    {
        return $this->hasMany(Reimbursement::class, 'id_user', 'id_user');
    }

    public function reimbursementDisetujui(): HasMany
    {
        return $this->hasMany(Reimbursement::class, 'id_penyetuju', 'id_user');
    }

    public function reimbursementDicairkan(): HasMany
    {
        return $this->hasMany(Reimbursement::class, 'id_pencair', 'id_user');
    }

    public function pengeluaranDicatat(): HasMany
    {
        return $this->hasMany(Pengeluaran::class, 'id_user', 'id_user');
    }
}
