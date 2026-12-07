<?php

namespace App\Livewire;

use App\Enums\RabStatus;
use App\Enums\ReimbursementStatus;
use App\Models\PengajuanRab;
use App\Models\Reimbursement;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Lonceng notifikasi di topbar (KB-02): daftar hal yang menunggu tindakan atau baru berubah status.
 * Diperbarui real-time lewat saluran Reverb yang sama dengan dasbor.
 */
class Notifikasi extends Component
{
    /** @return array<string, string> */
    public function getListeners(): array
    {
        $id = auth()->id();

        return [
            "echo-private:pengguna.{$id},.rab.status-berubah" => '$refresh',
            "echo-private:pengguna.{$id},.reimbursement.status-berubah" => '$refresh',
            'echo-private:utama,.rab.status-berubah' => '$refresh',
            'echo-private:utama,.reimbursement.status-berubah' => '$refresh',
        ];
    }

    public function render(): View
    {
        $user = auth()->user();
        $item = collect();

        if ($user->isCabang()) {
            PengajuanRab::query()->versiTerbaru()->with('kegiatan:id_kegiatan,nama_kegiatan')
                ->where('id_user', $user->id_user)->where('status', RabStatus::PerluRevisi->value)->get()
                ->each(fn ($r) => $item->push([
                    'judul' => "RAB {$r->kegiatan->nama_kegiatan} perlu revisi",
                    'waktu' => $r->tgl_keputusan,
                    'url' => route('rab.ubah', $r),
                    'nada' => 'emas',
                ]));

            Reimbursement::query()->with('kegiatan:id_kegiatan,nama_kegiatan')
                ->where('id_user', $user->id_user)
                ->whereIn('status', [ReimbursementStatus::Disetujui->value, ReimbursementStatus::Ditolak->value, ReimbursementStatus::Dicairkan->value])
                ->where('updated_at', '>=', now()->subDays(7))
                ->latest('updated_at')->get()
                ->each(fn ($r) => $item->push([
                    'judul' => "Reimbursement {$r->kegiatan->nama_kegiatan} {$r->status->label()}",
                    'waktu' => $r->updated_at,
                    'url' => route('reimbursement.daftar'),
                    'nada' => $r->status === ReimbursementStatus::Ditolak ? 'merah' : 'hijau',
                ]));
        }

        if ($user->isUtama()) {
            PengajuanRab::query()->with('kegiatan:id_kegiatan,nama_kegiatan')
                ->where('status', RabStatus::Diajukan->value)->where('id_user', '!=', $user->id_user)->get()
                ->each(fn ($r) => $item->push([
                    'judul' => "RAB {$r->kegiatan->nama_kegiatan} menunggu verifikasi",
                    'waktu' => $r->tgl_diajukan,
                    'url' => route('rab.detail', $r),
                    'nada' => 'biru',
                ]));

            User::query()->where('menunggu_persetujuan', true)->get()
                ->each(fn ($u) => $item->push([
                    'judul' => "Pendaftaran akun {$u->nama_lengkap} menunggu persetujuan",
                    'waktu' => $u->created_at,
                    'url' => route('pengguna.kelola'),
                    'nada' => 'emas',
                ]));

            Reimbursement::query()->with('kegiatan:id_kegiatan,nama_kegiatan')->aktif()->get()
                ->each(fn ($r) => $item->push([
                    'judul' => 'Reimbursement '.$r->kegiatan->nama_kegiatan.($r->status === ReimbursementStatus::Diajukan ? ' menunggu persetujuan' : ' menunggu pencairan'),
                    'waktu' => $r->tgl_diajukan,
                    'url' => route('reimbursement.daftar'),
                    'nada' => 'biru',
                ]));
        }

        return view('livewire.notifikasi', [
            'item' => $item->sortByDesc(fn ($i) => $i['waktu']?->timestamp ?? 0)->values()->take(8),
            'jumlah' => $item->count(),
        ]);
    }
}
