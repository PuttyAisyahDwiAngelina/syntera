<?php

namespace App\Services;

use App\Enums\RabStatus;
use App\Events\StatusRabBerubah;
use App\Exceptions\AturanBisnisException;
use App\Models\Kegiatan;
use App\Models\PengajuanRab;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Penyusunan, revisi, pengajuan, dan persetujuan RAB (KF-010 s.d. KF-015; AB-01, AB-02, AB-03).
 *
 * Setiap perubahan status memakai DB::transaction() + lockForUpdate() pada baris RAB, lalu memvalidasi
 * ulang status terkini (idempotent transition guard) sebelum menulis.
 */
class RabService
{
    public function __construct(private readonly AuditService $audit)
    {
    }

    /**
     * KF-010: menyusun RAB pertama sebuah kegiatan (versi 1, berstatus draf).
     *
     * @param  list<array{id_kategori:int,uraian:string,kuantitas:float|int|string,satuan:string,harga_satuan:float|int|string}>  $rincian
     */
    public function buat(User $user, int $idKegiatan, array $rincian): PengajuanRab
    {
        Gate::forUser($user)->authorize('create', PengajuanRab::class);

        return DB::transaction(function () use ($user, $idKegiatan, $rincian) {
            $kegiatan = Kegiatan::query()->lockForUpdate()->findOrFail($idKegiatan);

            if ($kegiatan->status === \App\Enums\KegiatanStatus::Dibatalkan) {
                throw new AturanBisnisException('Kegiatan ini sudah dibatalkan sehingga RAB tidak dapat disusun.', 'KF-051');
            }

            if ($kegiatan->pengajuanRab()->exists()) {
                throw new AturanBisnisException(
                    'Kegiatan ini sudah memiliki RAB; gunakan revisi untuk membuat versi baru (AB-01).',
                    'AB-01'
                );
            }

            $rab = PengajuanRab::create([
                'id_kegiatan' => $kegiatan->id_kegiatan,
                'id_user' => $user->id_user,
                'versi' => 1,
                'status' => RabStatus::Draf,
            ]);

            $this->isiRincian($rab, $rincian);
            $this->audit->catat($user, 'rab.dibuat', $rab, null, $this->ringkas($rab));

            return $rab->refresh();
        });
    }

    /**
     * Mengganti seluruh rincian pada RAB yang masih draf.
     *
     * @param  list<array<string, mixed>>  $rincian
     */
    public function perbaruiDraf(User $user, PengajuanRab $rab, array $rincian): PengajuanRab
    {
        return DB::transaction(function () use ($user, $rab, $rincian) {
            $terkini = PengajuanRab::query()->lockForUpdate()->findOrFail($rab->id_rab);
            Gate::forUser($user)->authorize('ubah', $terkini);

            $lama = $this->ringkas($terkini);
            $this->isiRincian($terkini, $rincian);
            $this->audit->catat($user, 'rab.diubah', $terkini, $lama, $this->ringkas($terkini));

            return $terkini->refresh();
        });
    }

    /**
     * KF-012 / AB-01: revisi disimpan sebagai VERSI BARU; versi sebelumnya tetap utuh.
     *
     * @param  list<array<string, mixed>>  $rincian
     */
    public function revisi(User $user, PengajuanRab $dasar, array $rincian): PengajuanRab
    {
        return DB::transaction(function () use ($user, $dasar, $rincian) {
            // Kunci baris kegiatan agar dua revisi bersamaan tidak membuat nomor versi ganda.
            Kegiatan::query()->lockForUpdate()->findOrFail($dasar->id_kegiatan);
            $terkini = PengajuanRab::query()->lockForUpdate()->findOrFail($dasar->id_rab);

            Gate::forUser($user)->authorize('revisi', $terkini);

            $versiTertinggi = (int) PengajuanRab::query()->where('id_kegiatan', $terkini->id_kegiatan)->max('versi');
            if ($terkini->versi !== $versiTertinggi) {
                throw new AturanBisnisException('Hanya versi RAB terbaru yang dapat direvisi (AB-01).', 'AB-01');
            }

            $baru = PengajuanRab::create([
                'id_kegiatan' => $terkini->id_kegiatan,
                'id_user' => $user->id_user,
                'versi' => $versiTertinggi + 1,
                'status' => RabStatus::Draf,
            ]);

            $this->isiRincian($baru, $rincian);
            $this->audit->catat(
                $user,
                'rab.revisi',
                $baru,
                $this->ringkas($terkini),
                $this->ringkas($baru),
                "Versi {$baru->versi} dibuat dari versi {$terkini->versi}"
            );

            return $baru->refresh();
        });
    }

    /** KF-011: mengajukan RAB ke Utama (draf -> diajukan). */
    public function ajukan(User $user, PengajuanRab $rab): PengajuanRab
    {
        return DB::transaction(function () use ($user, $rab) {
            $terkini = PengajuanRab::query()->lockForUpdate()->findOrFail($rab->id_rab);

            if ($terkini->status !== RabStatus::Draf) {
                throw new AturanBisnisException('RAB ini sudah diajukan atau sudah diputuskan.', 'AB-02');
            }

            Gate::forUser($user)->authorize('ajukan', $terkini);

            if (! $terkini->rincian()->exists()) {
                throw new AturanBisnisException('RAB harus memiliki minimal satu rincian sebelum diajukan.', 'KF-011');
            }

            $lama = $this->ringkas($terkini);
            $terkini->update(['status' => RabStatus::Diajukan, 'tgl_diajukan' => now()]);

            $this->audit->catat($user, 'rab.diajukan', $terkini, $lama, $this->ringkas($terkini));
            event(StatusRabBerubah::dari($terkini));

            return $terkini->refresh();
        });
    }

    /**
     * KF-014 / KF-015: Utama menyetujui, menolak, atau mengembalikan RAB untuk direvisi.
     *
     * @param  'setujui'|'tolak'|'kembalikan'  $keputusan
     */
    public function putuskan(User $user, PengajuanRab $rab, string $keputusan, ?string $catatan = null): PengajuanRab
    {
        return DB::transaction(function () use ($user, $rab, $keputusan, $catatan) {
            $terkini = PengajuanRab::query()->lockForUpdate()->findOrFail($rab->id_rab);

            // Idempotent transition guard: pemanggil kedua yang menunggu kunci melihat status final dan ditolak.
            if ($terkini->status !== RabStatus::Diajukan) {
                throw new AturanBisnisException('RAB ini sudah diputuskan atau belum diajukan.', 'AB-02');
            }

            // AB-03 (penyetuju != pengaju) ditegakkan Policy pada data yang baru dikunci.
            Gate::forUser($user)->authorize('putuskan', $terkini);

            $status = match ($keputusan) {
                'setujui' => RabStatus::Disetujui,
                'tolak' => RabStatus::Ditolak,
                'kembalikan' => RabStatus::PerluRevisi,
                default => throw new AturanBisnisException('Keputusan tidak dikenal.', 'KF-015'),
            };

            if ($status !== RabStatus::Disetujui && blank($catatan)) {
                throw new AturanBisnisException('Catatan wajib diisi saat menolak atau mengembalikan RAB.', 'KF-014');
            }

            $lama = $this->ringkas($terkini);
            $terkini->update([
                'status' => $status,
                'id_penyetuju' => $user->id_user,
                'catatan_utama' => $catatan,
                'tgl_keputusan' => now(),
            ]);

            $this->audit->catat($user, 'rab.'.$status->value, $terkini, $lama, $this->ringkas($terkini), $catatan);
            event(StatusRabBerubah::dari($terkini));

            return $terkini->refresh();
        });
    }

    /**
     * @param  list<array<string, mixed>>  $rincian
     */
    private function isiRincian(PengajuanRab $rab, array $rincian): void
    {
        if ($rincian === []) {
            throw new AturanBisnisException('RAB harus memiliki minimal satu rincian pos anggaran.', 'KF-010');
        }

        // Hapus massal sengaja lewat query (RAB masih draf, jadi guard AB-02 tidak relevan).
        $rab->rincian()->delete();

        foreach (array_values($rincian) as $indeks => $baris) {
            $rab->rincian()->create([
                'no_rincian' => $indeks + 1,
                'id_kategori' => $baris['id_kategori'],
                'uraian' => $baris['uraian'],
                'kuantitas' => $baris['kuantitas'],
                'satuan' => $baris['satuan'],
                'harga_satuan' => $baris['harga_satuan'],
            ]);
        }
    }

    /** @return array<string, mixed> */
    private function ringkas(PengajuanRab $rab): array
    {
        return [
            'versi' => $rab->versi,
            'status' => $rab->status->value,
            'total_rab' => $rab->total_rab,
            'id_penyetuju' => $rab->id_penyetuju,
        ];
    }
}
