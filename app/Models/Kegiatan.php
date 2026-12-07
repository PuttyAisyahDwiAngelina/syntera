<?php

namespace App\Models;

use App\Enums\KegiatanStatus;
use App\Enums\RabStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Kegiatan extends Model
{
    protected $table = 'kegiatan';

    protected $primaryKey = 'id_kegiatan';

    protected $fillable = ['nama_kegiatan', 'deskripsi', 'tahun', 'tgl_mulai', 'tgl_selesai', 'status'];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'tgl_mulai' => 'date',
            'tgl_selesai' => 'date',
            'status' => KegiatanStatus::class,
        ];
    }

    // ---- Relasi ----

    public function pengajuanRab(): HasMany
    {
        return $this->hasMany(PengajuanRab::class, 'id_kegiatan', 'id_kegiatan')->orderBy('versi');
    }

    /** Versi RAB terbaru (versi tertinggi). */
    public function rabTerbaru(): HasOne
    {
        return $this->hasOne(PengajuanRab::class, 'id_kegiatan', 'id_kegiatan')->ofMany('versi', 'max');
    }

    /** RAB yang sudah disetujui (maksimal satu, dijamin unique index). */
    public function rabDisetujui(): HasOne
    {
        return $this->hasOne(PengajuanRab::class, 'id_kegiatan', 'id_kegiatan')
            ->where('status', RabStatus::Disetujui->value);
    }

    public function pengeluaran(): HasMany
    {
        return $this->hasMany(Pengeluaran::class, 'id_kegiatan', 'id_kegiatan');
    }

    public function reimbursement(): HasMany
    {
        return $this->hasMany(Reimbursement::class, 'id_kegiatan', 'id_kegiatan');
    }

    public function penerimaanDanaSponsor(): HasMany
    {
        return $this->hasMany(PenerimaanDanaSponsor::class, 'id_kegiatan', 'id_kegiatan');
    }

    // ---- Scope ----

    /** Kegiatan yang belum selesai (direncanakan atau berjalan). */
    /** Kegiatan yang masih dapat menerima transaksi (pengeluaran/reimbursement): semua selain Dibatalkan, termasuk yang sudah Selesai. */
    public function scopeDapatBertransaksi(Builder $query): Builder
    {
        return $query->where('status', '!=', KegiatanStatus::Dibatalkan->value);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status', [KegiatanStatus::Direncanakan->value, KegiatanStatus::Berjalan->value]);
    }

    public function scopeTahun(Builder $query, int $tahun): Builder
    {
        return $query->where('tahun', $tahun);
    }

    public function scopeDiajukan(Builder $query): Builder
    {
        return $query->whereHas('rabTerbaru', fn (Builder $q) => $q->where('status', RabStatus::Diajukan->value));
    }

    public function scopeDisetujui(Builder $query): Builder
    {
        return $query->whereHas('rabDisetujui');
    }

    // ---- Ringkasan keuangan (AB-10, KF-040, KF-041) ----

    public function totalPengeluaran(): float
    {
        return round((float) $this->pengeluaran()->sum('total_pengeluaran'), 2);
    }

    public function totalDanaSponsorDiterima(): float
    {
        return round((float) $this->penerimaanDanaSponsor()->sum('jumlah_diterima'), 2);
    }

    /**
     * Pendapatan sponsor yang boleh diakui = min(dana diterima, biaya terealisasi).
     * Contoh PRD 7.4: diterima Rp10.000.000, realisasi Rp4.000.000 -> pendapatan Rp4.000.000.
     */
    public function pendapatanSponsorTerealisasi(): float
    {
        return round(min($this->totalDanaSponsorDiterima(), $this->totalPengeluaran()), 2);
    }

    /** Saldo liabilitas "Dana Sponsor Diterima di Muka" yang belum diakui sebagai pendapatan. */
    public function danaSponsorDiMuka(): float
    {
        return round($this->totalDanaSponsorDiterima() - $this->pendapatanSponsorTerealisasi(), 2);
    }
}
