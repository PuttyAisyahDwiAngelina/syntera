<?php

namespace App\Policies;

use App\Enums\ReimbursementStatus;
use App\Models\Reimbursement;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Otorisasi reimbursement. Persetujuan dan pencairan sama-sama khusus Utama; pemisahan penyetuju/pencair (AB-09)
 * sengaja dilonggarkan atas keputusan pemilik sistem, sehingga satu pengguna Utama boleh melakukan keduanya.
 * (Pemisahan tugas RAB, AB-03, tetap berlaku pada PengajuanRabPolicy.)
 */
class ReimbursementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_aktif && ($user->isCabang() || $user->isUtama());
    }

    public function view(User $user, Reimbursement $reimbursement): bool
    {
        return $user->isUtama() || $reimbursement->id_user === $user->id_user;
    }

    public function ajukan(User $user): Response
    {
        return $user->isCabang() ? Response::allow() : Response::deny('Hanya petugas Cabang yang dapat mengajukan reimbursement.');
    }

    public function putuskan(User $user, Reimbursement $reimbursement): Response
    {
        if (! $user->isUtama()) {
            return Response::deny('Hanya Utama yang dapat memutuskan reimbursement.');
        }

        return $reimbursement->status === ReimbursementStatus::Diajukan
            ? Response::allow()
            : Response::deny('Pengajuan ini tidak sedang menunggu keputusan.');
    }

    public function cairkan(User $user, Reimbursement $reimbursement): Response
    {
        // Siapa pun dengan peran Utama boleh mencairkan, termasuk penyetujunya sendiri.
        if (! $user->isUtama()) {
            return Response::deny('Hanya Utama yang dapat mencatat pencairan dana.');
        }

        return $reimbursement->status === ReimbursementStatus::Disetujui && $reimbursement->id_pencair === null
            ? Response::allow()
            : Response::deny('Pengajuan belum disetujui atau dananya sudah dicairkan.');
    }
}
