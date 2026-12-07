<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenerimaanDanaSponsor extends Model
{
    protected $table = 'penerimaan_dana_sponsor';

    protected $primaryKey = 'id_penerimaan';

    protected $fillable = [
        'id_sponsor', 'id_kegiatan', 'id_user', 'tgl_terima', 'jumlah_diterima',
        'no_bukti_transfer', 'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tgl_terima' => 'date',
            'jumlah_diterima' => 'decimal:2',
        ];
    }

    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(Sponsor::class, 'id_sponsor', 'id_sponsor');
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(Kegiatan::class, 'id_kegiatan', 'id_kegiatan');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
