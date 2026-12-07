<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    protected $table = 'invoice';

    protected $primaryKey = 'id_invoice';

    protected $fillable = [
        'id_pengeluaran', 'id_vendor', 'id_user', 'no_invoice', 'tgl_invoice', 'total_invoice',
        'status_verifikasi', 'alasan_tidak_valid', 'path_file', 'teks_ocr',
        'dikonfirmasi_pengguna', 'tgl_dikonfirmasi',
    ];

    protected function casts(): array
    {
        return [
            'tgl_invoice' => 'date',
            'total_invoice' => 'decimal:2',
            'status_verifikasi' => InvoiceStatus::class,
            'dikonfirmasi_pengguna' => 'boolean',
            'tgl_dikonfirmasi' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // KF-024: tentukan status verifikasi setiap kali invoice disimpan.
        static::saving(function (self $invoice) {
            $invoice->terapkanAturanBisnis();
        });
    }

    /**
     * AK-04: tanpa konfirmasi pengguna -> "menunggu".
     * AB-07: total invoice harus sama dengan pengeluaran.
     * AB-06: tanggal invoice harus dalam rentang pelaksanaan kegiatan.
     * (AB-05 dijamin unique index uq_invoice_vendor_nomor.)
     */
    public function terapkanAturanBisnis(): void
    {
        $pengeluaran = Pengeluaran::query()->with('kegiatan')->findOrFail($this->id_pengeluaran);

        // Vendor selalu mengikuti pengeluaran (dijaga juga oleh FK komposit).
        $this->id_vendor = $pengeluaran->id_vendor;

        if (! $this->dikonfirmasi_pengguna) {
            $this->status_verifikasi = InvoiceStatus::Menunggu;
            $this->alasan_tidak_valid = null;

            return;
        }

        $alasan = [];

        if (round((float) $this->total_invoice, 2) !== round((float) $pengeluaran->total_pengeluaran, 2)) {
            $alasan[] = 'Total invoice tidak cocok dengan nilai pengeluaran';
        }

        $kegiatan = $pengeluaran->kegiatan;
        $tanggal = $this->tgl_invoice;
        if ($tanggal->lt($kegiatan->tgl_mulai) || $tanggal->gt($kegiatan->tgl_selesai)) {
            $alasan[] = 'Tanggal invoice berada di luar rentang pelaksanaan kegiatan';
        }

        $this->status_verifikasi = $alasan === [] ? InvoiceStatus::Valid : InvoiceStatus::TidakValid;
        $this->alasan_tidak_valid = $alasan === [] ? null : implode('; ', $alasan);
    }

    public function pengeluaran(): BelongsTo
    {
        return $this->belongsTo(Pengeluaran::class, 'id_pengeluaran', 'id_pengeluaran');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'id_vendor', 'id_vendor');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function scopeValid(Builder $query): Builder
    {
        return $query->where('status_verifikasi', InvoiceStatus::Valid->value);
    }

    public function scopeTidakValid(Builder $query): Builder
    {
        return $query->where('status_verifikasi', InvoiceStatus::TidakValid->value);
    }
}
