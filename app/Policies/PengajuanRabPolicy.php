<?php

namespace App\Policies;

use App\Enums\RabStatus;
use App\Models\PengajuanRab;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Pemisahan tugas RAB (AB-03) dan kunci RAB disetujui (AB-02), ditegakkan di server.
 * Pemeriksaan identitas dilakukan SEBELUM pemeriksaan peran, sehingga pengguna yang kebetulan
 * memegang dua peran tetap tidak dapat menyetujui RAB miliknya sendiri.
 */
class PengajuanRabPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_aktif && ($user->isCabang() || $user->isUtama());
    }

    public function view(User $user, PengajuanRab $rab): bool
    {
        // Utama tidak melihat draf Cabang yang belum diajukan.
        return $user->isCabang() || ($user->isUtama() && $rab->status !== RabStatus::Draf);
    }

    public function create(User $user): Response
    {
        return $user->isCabang() ? Response::allow() : Response::deny('Hanya petugas Cabang yang dapat menyusun RAB.');
    }

    public function ubah(User $user, PengajuanRab $rab): Response
    {
        if (! $user->isCabang() || $rab->id_user !== $user->id_user) {
            return Response::deny('Hanya pengaju (Cabang) yang dapat mengubah RAB ini.');
        }

        return $rab->status === RabStatus::Draf
            ? Response::allow()
            : Response::deny('Hanya RAB berstatus draf yang dapat diubah; gunakan revisi untuk membuat versi baru.');
    }

    public function ajukan(User $user, PengajuanRab $rab): Response
    {
        if (! $user->isCabang() || $rab->id_user !== $user->id_user) {
            return Response::deny('Hanya pengaju (Cabang) yang dapat mengajukan RAB ini.');
        }

        return $rab->status === RabStatus::Draf
            ? Response::allow()
            : Response::deny('Hanya RAB berstatus draf yang dapat diajukan.');
    }

    public function revisi(User $user, PengajuanRab $rab): Response
    {
        if (! $user->isCabang()) {
            return Response::deny('Hanya petugas Cabang yang dapat merevisi RAB.');
        }

        if ($rab->status !== RabStatus::PerluRevisi) {
            return Response::deny('Hanya RAB berstatus perlu revisi yang dapat direvisi.');
        }

        // Versi lama yang sudah memiliki penerus tidak dapat direvisi lagi (AB-01).
        return $rab->adalahVersiTerbaru()
            ? Response::allow()
            : Response::deny('Hanya versi RAB terbaru yang dapat direvisi (AB-01).');
    }

    public function putuskan(User $user, PengajuanRab $rab): Response
    {
        if ($rab->id_user === $user->id_user) {
            return Response::deny('Penyetuju RAB tidak boleh sama dengan pengaju (AB-03).');
        }

        if (! $user->isUtama()) {
            return Response::deny('Hanya Utama yang dapat memutuskan RAB.');
        }

        return $rab->status === RabStatus::Diajukan
            ? Response::allow()
            : Response::deny('RAB ini tidak sedang menunggu keputusan.');
    }
}
