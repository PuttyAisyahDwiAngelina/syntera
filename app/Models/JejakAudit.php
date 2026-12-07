<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** AK-02: catatan audit append-only; tidak dapat diubah atau dihapus lewat aplikasi. */
class JejakAudit extends Model
{
    protected $table = 'jejak_audit';

    protected $primaryKey = 'id_audit';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_user', 'aksi', 'objek_tipe', 'objek_id', 'nilai_lama', 'nilai_baru', 'keterangan', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'nilai_lama' => 'array',
            'nilai_baru' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new DomainException('Jejak audit tidak dapat diubah (AK-02).'));
        static::deleting(fn () => throw new DomainException('Jejak audit tidak dapat dihapus (AK-02).'));
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
