<?php

namespace App\Services;

use App\Enums\KegiatanStatus;
use App\Enums\TipeAkun;
use App\Exceptions\AturanBisnisException;
use App\Models\Akun;
use App\Models\KategoriAnggaran;
use App\Models\Kegiatan;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Pengelolaan data induk: akun perkiraan (KF-050), kategori anggaran (KF-051), kegiatan, dan vendor.
 * Aturan ditegakkan di sini (bukan hanya di formulir): kode unik (AB-11), larangan menghapus data yang masih
 * dipakai transaksi, dan konsistensi tanggal kegiatan dengan invoice yang sudah tercatat (AB-06).
 */
class MasterDataService
{
    public function __construct(private readonly AuditService $audit)
    {
    }

    // ---- Akun perkiraan (KF-050) ----

    /** @param  array{kode_akun:string,nama_akun:string,tipe:string}  $data */
    public function simpanAkun(User $aktor, ?Akun $akun, array $data): Akun
    {
        $this->otorisasi($aktor);

        return $this->transaksi(function () use ($aktor, $akun, $data) {
            $kode = trim($data['kode_akun']);
            $tipe = TipeAkun::from($data['tipe']);

            $this->pastikanKodeUnik(Akun::query(), 'kode_akun', $kode, $akun?->id_akun, 'id_akun', 'Kode akun');

            if ($akun !== null && $akun->tipe === TipeAkun::Beban && $tipe !== TipeAkun::Beban && $akun->kategoriAnggaran()->exists()) {
                throw new AturanBisnisException('Tipe akun tidak dapat diubah dari Beban selama masih dipakai kategori anggaran.', 'KF-050');
            }

            $lama = $akun?->only(['kode_akun', 'nama_akun', 'tipe']);
            $akun ??= new Akun();
            $akun->fill(['kode_akun' => $kode, 'nama_akun' => trim($data['nama_akun']), 'tipe' => $tipe])->save();

            $this->audit->catat($aktor, $lama ? 'akun.diubah' : 'akun.dibuat', $akun, $lama, $akun->only(['kode_akun', 'nama_akun', 'tipe']));

            return $akun;
        });
    }

    public function hapusAkun(User $aktor, Akun $akun): void
    {
        $this->otorisasi($aktor);

        DB::transaction(function () use ($aktor, $akun) {
            if ($akun->kategoriAnggaran()->exists()) {
                throw new AturanBisnisException('Akun tidak dapat dihapus karena masih dipakai kategori anggaran.', 'KF-050');
            }

            $this->audit->catat($aktor, 'akun.dihapus', $akun, $akun->only(['kode_akun', 'nama_akun', 'tipe']), null);
            $akun->delete();
        });
    }

    // ---- Kategori anggaran (KF-051) ----

    /** @param  array{kode_kategori:string,nama_kategori:string,id_akun:int}  $data */
    public function simpanKategori(User $aktor, ?KategoriAnggaran $kategori, array $data): KategoriAnggaran
    {
        $this->otorisasi($aktor);

        return $this->transaksi(function () use ($aktor, $kategori, $data) {
            $kode = trim($data['kode_kategori']);
            $akun = Akun::query()->findOrFail($data['id_akun']);

            $this->pastikanKodeUnik(KategoriAnggaran::query(), 'kode_kategori', $kode, $kategori?->id_kategori, 'id_kategori', 'Kode kategori');

            // Rincian RAB adalah biaya: kategori hanya boleh dipetakan ke akun bertipe Beban.
            if ($akun->tipe !== TipeAkun::Beban) {
                throw new AturanBisnisException('Kategori anggaran harus dipetakan ke akun bertipe Beban.', 'KF-051');
            }

            $lama = $kategori?->only(['kode_kategori', 'nama_kategori', 'id_akun']);
            $kategori ??= new KategoriAnggaran();
            $kategori->fill(['kode_kategori' => $kode, 'nama_kategori' => trim($data['nama_kategori']), 'id_akun' => $akun->id_akun])->save();

            $this->audit->catat($aktor, $lama ? 'kategori.diubah' : 'kategori.dibuat', $kategori, $lama, $kategori->only(['kode_kategori', 'nama_kategori', 'id_akun']));

            return $kategori;
        });
    }

    public function hapusKategori(User $aktor, KategoriAnggaran $kategori): void
    {
        $this->otorisasi($aktor);

        DB::transaction(function () use ($aktor, $kategori) {
            if ($kategori->rincianRab()->exists()) {
                throw new AturanBisnisException('Kategori tidak dapat dihapus karena sudah dipakai pada rincian RAB.', 'KF-051');
            }

            $this->audit->catat($aktor, 'kategori.dihapus', $kategori, $kategori->only(['kode_kategori', 'nama_kategori', 'id_akun']), null);
            $kategori->delete();
        });
    }

    // ---- Vendor ----

    /**
     * @param  array{nama_vendor:string,alamat?:?string,telepon?:list<string>}  $data
     */
    public function simpanVendor(User $aktor, ?Vendor $vendor, array $data): Vendor
    {
        $this->otorisasi($aktor);

        return DB::transaction(function () use ($aktor, $vendor, $data) {
            $lama = $vendor?->only(['nama_vendor', 'alamat']);
            $vendor ??= new Vendor();
            $vendor->fill(['nama_vendor' => trim($data['nama_vendor']), 'alamat' => ($data['alamat'] ?? null) ?: null])->save();

            // Atribut multivalued: ganti seluruh nomor telepon dengan daftar terbaru (tanpa duplikat/kosong).
            $vendor->telepon()->delete();
            foreach (array_values(array_unique(array_filter(array_map('trim', $data['telepon'] ?? [])))) as $no) {
                $vendor->telepon()->create(['no_telp' => $no]);
            }

            $this->audit->catat($aktor, $lama ? 'vendor.diubah' : 'vendor.dibuat', $vendor, $lama, [
                'nama_vendor' => $vendor->nama_vendor,
                'alamat' => $vendor->alamat,
                'telepon' => $vendor->telepon()->pluck('no_telp')->all(),
            ]);

            return $vendor->refresh();
        });
    }

    public function hapusVendor(User $aktor, Vendor $vendor): void
    {
        $this->otorisasi($aktor);

        DB::transaction(function () use ($aktor, $vendor) {
            if ($vendor->pengeluaran()->exists()) {
                throw new AturanBisnisException('Vendor tidak dapat dihapus karena sudah memiliki pengeluaran tercatat.', 'KF-050');
            }

            $this->audit->catat($aktor, 'vendor.dihapus', $vendor, ['nama_vendor' => $vendor->nama_vendor], null);
            $vendor->delete(); // nomor telepon ikut terhapus (FK cascade)
        });
    }

    // ---- Kegiatan ----

    /**
     * @param  array{nama_kegiatan:string,deskripsi?:?string,tahun:int|string,tgl_mulai:string,tgl_selesai:string,status:string}  $data
     */
    public function simpanKegiatan(User $aktor, ?Kegiatan $kegiatan, array $data): Kegiatan
    {
        $this->otorisasi($aktor);

        return DB::transaction(function () use ($aktor, $kegiatan, $data) {
            $mulai = \Carbon\Carbon::parse($data['tgl_mulai'])->startOfDay();
            $selesai = \Carbon\Carbon::parse($data['tgl_selesai'])->startOfDay();

            if ($selesai->lt($mulai)) {
                throw new AturanBisnisException('Tanggal selesai tidak boleh sebelum tanggal mulai.', 'KF-051');
            }

            // AB-06: tanggal invoice harus berada dalam rentang kegiatan; jangan membuat invoice lama menjadi di luar rentang.
            if ($kegiatan !== null) {
                $diLuar = \App\Models\Invoice::query()
                    ->whereHas('pengeluaran', fn ($q) => $q->where('id_kegiatan', $kegiatan->id_kegiatan))
                    ->where(fn ($q) => $q->where('tgl_invoice', '<', $mulai->toDateString())->orWhere('tgl_invoice', '>', $selesai->toDateString()))
                    ->count();

                if ($diLuar > 0) {
                    throw new AturanBisnisException("Rentang tanggal tidak dapat diubah: {$diLuar} invoice kegiatan ini akan berada di luar rentang (AB-06).", 'AB-06');
                }
            }

            $lama = $kegiatan?->only(['nama_kegiatan', 'tahun', 'tgl_mulai', 'tgl_selesai', 'status']);
            $statusBaru = KegiatanStatus::from($data['status']);
            $statusLama = $kegiatan?->status;
            $this->periksaPerubahanStatus($kegiatan, $statusLama, $statusBaru);
            $kegiatan ??= new Kegiatan();
            $kegiatan->fill([
                'nama_kegiatan' => trim($data['nama_kegiatan']),
                'deskripsi' => ($data['deskripsi'] ?? null) ?: null,
                'tahun' => (int) $data['tahun'],
                'tgl_mulai' => $mulai,
                'tgl_selesai' => $selesai,
                'status' => $statusBaru,
            ])->save();

            $this->audit->catat($aktor, $lama ? 'kegiatan.diubah' : 'kegiatan.dibuat', $kegiatan, $lama, $kegiatan->only(['nama_kegiatan', 'tahun', 'tgl_mulai', 'tgl_selesai', 'status']));

            if ($statusBaru === KegiatanStatus::Dibatalkan && $statusLama !== KegiatanStatus::Dibatalkan) {
                $this->hentikanRab($aktor, $kegiatan);
            }

            return $kegiatan->refresh();
        });
    }

    /**
     * Mengubah status kegiatan langsung dari daftar (dropdown). Status Dibatalkan menghentikan semua RAB yang belum
     * disetujui dan bersifat final: kegiatan yang sudah dibatalkan tidak dapat diaktifkan kembali.
     *
     * @return array{kegiatan:Kegiatan,rab_dihentikan:int}
     */
    public function ubahStatusKegiatan(User $aktor, Kegiatan $kegiatan, string $status): array
    {
        $this->otorisasi($aktor);

        $baru = KegiatanStatus::tryFrom($status) ?? throw new AturanBisnisException('Status kegiatan tidak dikenal.', 'KF-051');

        return DB::transaction(function () use ($aktor, $kegiatan, $baru) {
            $kegiatan = Kegiatan::query()->lockForUpdate()->findOrFail($kegiatan->id_kegiatan);
            $lama = $kegiatan->status;

            if ($lama === $baru) {
                return ['kegiatan' => $kegiatan, 'rab_dihentikan' => 0];
            }

            $this->periksaPerubahanStatus($kegiatan, $lama, $baru);

            $kegiatan->update(['status' => $baru]);
            $this->audit->catat($aktor, 'kegiatan.status_diubah', $kegiatan, ['status' => $lama->value], ['status' => $baru->value]);

            $dihentikan = $baru === KegiatanStatus::Dibatalkan ? $this->hentikanRab($aktor, $kegiatan) : 0;

            return ['kegiatan' => $kegiatan->refresh(), 'rab_dihentikan' => $dihentikan];
        });
    }

    /** Aturan perpindahan status: pembatalan bersifat final dan tidak boleh ada reimbursement yang masih berjalan. */
    private function periksaPerubahanStatus(?Kegiatan $kegiatan, ?KegiatanStatus $lama, KegiatanStatus $baru): void
    {
        if ($lama === KegiatanStatus::Dibatalkan && $baru !== KegiatanStatus::Dibatalkan) {
            throw new AturanBisnisException('Kegiatan yang sudah dibatalkan tidak dapat diaktifkan kembali.', 'KF-051');
        }

        if ($kegiatan !== null && $baru === KegiatanStatus::Dibatalkan && $lama !== KegiatanStatus::Dibatalkan
            && $kegiatan->reimbursement()->aktif()->exists()) {
            throw new AturanBisnisException('Kegiatan tidak dapat dibatalkan karena masih ada reimbursement yang berjalan. Selesaikan atau tolak dulu.', 'KF-051');
        }
    }

    /** RAB yang belum disetujui (draf, diajukan, perlu revisi) dihentikan otomatis; RAB yang sudah disetujui tetap terkunci. */
    private function hentikanRab(User $aktor, Kegiatan $kegiatan): int
    {
        $daftar = \App\Models\PengajuanRab::query()
            ->where('id_kegiatan', $kegiatan->id_kegiatan)
            ->whereIn('status', [\App\Enums\RabStatus::Draf->value, \App\Enums\RabStatus::Diajukan->value, \App\Enums\RabStatus::PerluRevisi->value])
            ->lockForUpdate()
            ->get();

        foreach ($daftar as $rab) {
            $statusLama = $rab->status->value;
            $rab->update(['status' => \App\Enums\RabStatus::Dibatalkan]);
            $this->audit->catat($aktor, 'rab.dibatalkan', $rab, ['status' => $statusLama], ['status' => 'dibatalkan'], 'Kegiatan dibatalkan');
        }

        return $daftar->count();
    }

    public function hapusKegiatan(User $aktor, Kegiatan $kegiatan): void
    {
        $this->otorisasi($aktor);

        DB::transaction(function () use ($aktor, $kegiatan) {
            $dipakai = $kegiatan->pengajuanRab()->exists() || $kegiatan->pengeluaran()->exists()
                || $kegiatan->reimbursement()->exists() || $kegiatan->penerimaanDanaSponsor()->exists();

            if ($dipakai) {
                throw new AturanBisnisException('Kegiatan tidak dapat dihapus karena sudah memiliki RAB atau transaksi. Ubah statusnya menjadi Selesai.', 'KF-051');
            }

            $this->audit->catat($aktor, 'kegiatan.dihapus', $kegiatan, ['nama_kegiatan' => $kegiatan->nama_kegiatan], null);
            $kegiatan->delete();
        });
    }

    // ---- Pembantu ----

    private function otorisasi(User $aktor): void
    {
        Gate::forUser($aktor)->authorize('kelola-master');
    }

    /** AB-11: kode harus unik; unique index tetap menjadi penjaga terakhir bila terjadi balapan. */
    private function pastikanKodeUnik($query, string $kolom, string $kode, ?int $abaikanId, string $kolomId, string $label): void
    {
        $dipakai = $query->where($kolom, $kode)->when($abaikanId, fn ($q) => $q->where($kolomId, '!=', $abaikanId))->exists();

        if ($dipakai) {
            throw new AturanBisnisException("{$label} \"{$kode}\" sudah dipakai; kode harus unik (AB-11).", 'AB-11');
        }
    }

    /** @template T @param  callable():T  $aksi @return T */
    private function transaksi(callable $aksi): mixed
    {
        try {
            return DB::transaction($aksi);
        } catch (UniqueConstraintViolationException) {
            throw new AturanBisnisException('Kode sudah dipakai; kode harus unik (AB-11).', 'AB-11');
        }
    }
}
