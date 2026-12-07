<?php

namespace App\Services;

use App\Enums\RabStatus;
use App\Enums\ReimbursementStatus;
use App\Events\StatusReimbursementBerubah;
use App\Exceptions\AturanBisnisException;
use App\Models\Kegiatan;
use App\Models\PengajuanRab;
use App\Models\Reimbursement;
use App\Models\RincianRab;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Pengajuan, persetujuan, dan pencairan reimbursement (KF-030 s.d. KF-034; AB-08). */
class ReimbursementService
{
    public function __construct(private readonly AuditService $audit)
    {
    }

    /**
     * @param  array{id_kegiatan:int,nama_bank:string,no_rekening:string,atas_nama:string,detail:list<array{id_rab:int,no_rincian:int,jumlah:float|int|string,keterangan?:?string,bukti?:?\Illuminate\Http\UploadedFile}>}  $data
     */
    public function ajukan(User $user, array $data): Reimbursement
    {
        Gate::forUser($user)->authorize('ajukan', Reimbursement::class);

        $berkasTersimpan = [];

        try {
            return DB::transaction(function () use ($user, $data, &$berkasTersimpan) {
                // Kunci kegiatan: pengajuan bersamaan untuk kegiatan yang sama diserialisasi (AB-08).
                $kegiatan = Kegiatan::query()->lockForUpdate()->findOrFail($data['id_kegiatan']);

                if ($kegiatan->status === \App\Enums\KegiatanStatus::Dibatalkan) {
                    throw new AturanBisnisException('Kegiatan ini sudah dibatalkan sehingga reimbursement tidak dapat diajukan.', 'KF-051');
                }

                if (Reimbursement::query()->where('id_kegiatan', $kegiatan->id_kegiatan)->aktif()->exists()) {
                    throw new AturanBisnisException(
                        'Kegiatan ini masih memiliki pengajuan reimbursement aktif; selesaikan dulu sebelum mengajukan yang baru (AB-08).',
                        'AB-08'
                    );
                }

                $total = 0.0;
                $kunciDipakai = [];

                foreach ($data['detail'] as $baris) {
                    $kunci = $baris['id_rab'].'-'.$baris['no_rincian'];
                    if (isset($kunciDipakai[$kunci])) {
                        throw new AturanBisnisException('Satu rincian RAB hanya boleh muncul sekali dalam satu pengajuan.', 'KF-030');
                    }
                    $kunciDipakai[$kunci] = true;

                    $rincian = RincianRab::query()->where('id_rab', $baris['id_rab'])->where('no_rincian', $baris['no_rincian'])->first();
                    $rab = $rincian ? PengajuanRab::query()->find($rincian->id_rab) : null;

                    if ($rab === null || $rab->id_kegiatan !== $kegiatan->id_kegiatan || $rab->status !== RabStatus::Disetujui) {
                        throw new AturanBisnisException('Rincian yang diajukan harus berasal dari RAB yang disetujui untuk kegiatan ini.', 'KF-030');
                    }

                    $total += (float) $baris['jumlah'];
                }

                $reimbursement = Reimbursement::create([
                    'id_kegiatan' => $kegiatan->id_kegiatan,
                    'id_user' => $user->id_user,
                    'total_diajukan' => round($total, 2),
                    'status' => ReimbursementStatus::Diajukan,
                    'nama_bank' => $data['nama_bank'],
                    'no_rekening' => $data['no_rekening'],
                    'atas_nama' => $data['atas_nama'],
                    'tgl_diajukan' => now(),
                ]);

                foreach ($data['detail'] as $baris) {
                    $path = null;
                    if (($baris['bukti'] ?? null) !== null) {
                        $path = $baris['bukti']->store('bukti/'.now()->format('Y/m'), 'local');
                        $berkasTersimpan[] = $path;
                    }

                    $reimbursement->detail()->create([
                        'id_rab' => $baris['id_rab'],
                        'no_rincian' => $baris['no_rincian'],
                        'jumlah' => $baris['jumlah'],
                        'keterangan' => $baris['keterangan'] ?? null,
                        'path_bukti' => $path,
                    ]);
                }

                $this->audit->catat($user, 'reimbursement.diajukan', $reimbursement, null, $this->ringkas($reimbursement));
                event(StatusReimbursementBerubah::dari($reimbursement));

                return $reimbursement->refresh();
            });
        } catch (Throwable $e) {
            foreach ($berkasTersimpan as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $e;
        }
    }

    /**
     * KF-033: Utama menyetujui atau menolak (alasan wajib bila ditolak).
     *
     * @param  'setujui'|'tolak'  $keputusan
     */
    public function putuskan(User $user, Reimbursement $reimbursement, string $keputusan, ?string $alasan = null): Reimbursement
    {
        return DB::transaction(function () use ($user, $reimbursement, $keputusan, $alasan) {
            $terkini = Reimbursement::query()->lockForUpdate()->findOrFail($reimbursement->id_reimbursement);

            if ($terkini->status !== ReimbursementStatus::Diajukan) {
                throw new AturanBisnisException('Pengajuan ini sudah diputuskan.', 'KF-033');
            }

            Gate::forUser($user)->authorize('putuskan', $terkini);

            $status = match ($keputusan) {
                'setujui' => ReimbursementStatus::Disetujui,
                'tolak' => ReimbursementStatus::Ditolak,
                default => throw new AturanBisnisException('Keputusan tidak dikenal.', 'KF-033'),
            };

            if ($status === ReimbursementStatus::Ditolak && blank($alasan)) {
                throw new AturanBisnisException('Alasan penolakan wajib diisi.', 'KF-033');
            }

            $lama = $this->ringkas($terkini);
            $terkini->update([
                'status' => $status,
                'id_penyetuju' => $user->id_user,
                'alasan_penolakan' => $status === ReimbursementStatus::Ditolak ? $alasan : null,
                'tgl_keputusan' => now(),
            ]);

            $this->audit->catat($user, 'reimbursement.'.$status->value, $terkini, $lama, $this->ringkas($terkini), $alasan);
            event(StatusReimbursementBerubah::dari($terkini));

            return $terkini->refresh();
        });
    }

    /**
     * KF-034: mencatat pencairan dana. Pencairan dapat dicatat oleh pengguna Utama mana pun, termasuk penyetujunya.
     */
    public function cairkan(User $user, Reimbursement $reimbursement, string $noBuktiPencairan): Reimbursement
    {
        return DB::transaction(function () use ($user, $reimbursement, $noBuktiPencairan) {
            $terkini = Reimbursement::query()->lockForUpdate()->findOrFail($reimbursement->id_reimbursement);

            if ($terkini->status !== ReimbursementStatus::Disetujui || $terkini->id_pencair !== null) {
                throw new AturanBisnisException('Pengajuan belum disetujui atau dananya sudah dicairkan.', 'KF-034');
            }

            Gate::forUser($user)->authorize('cairkan', $terkini);

            $lama = $this->ringkas($terkini);
            $terkini->update([
                'status' => ReimbursementStatus::Dicairkan,
                'id_pencair' => $user->id_user,
                'tgl_dicairkan' => now(),
                'no_bukti_pencairan' => $noBuktiPencairan,
            ]);

            $this->audit->catat($user, 'reimbursement.dicairkan', $terkini, $lama, $this->ringkas($terkini), $noBuktiPencairan);
            event(StatusReimbursementBerubah::dari($terkini));

            return $terkini->refresh();
        });
    }

    /** @return array<string, mixed> */
    private function ringkas(Reimbursement $reimbursement): array
    {
        return [
            'status' => $reimbursement->status->value,
            'total_diajukan' => (string) $reimbursement->total_diajukan,
            'id_penyetuju' => $reimbursement->id_penyetuju,
            'id_pencair' => $reimbursement->id_pencair,
        ];
    }
}
