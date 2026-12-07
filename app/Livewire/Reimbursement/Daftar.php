<?php

namespace App\Livewire\Reimbursement;

use App\Enums\ReimbursementStatus;
use App\Livewire\Concerns\MenanganiAturan;
use App\Models\Reimbursement;
use App\Services\ReimbursementService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Reimbursement: Cabang memantau status pengajuannya (KF-031); Utama memeriksa, menyetujui/menolak, dan mencairkan
 * (KF-032, KF-033, KF-034). Hak aksi ditegakkan Policy di server.
 */
#[Title('Reimbursement')]
class Daftar extends Component
{
    use MenanganiAturan;

    #[Url(except: '')]
    public string $status = '';

    /** id reimbursement yang panel aksinya terbuka */
    public ?int $terbuka = null;

    /** id reimbursement yang rincian datanya sedang dibuka (diperiksa) */
    public ?int $diperiksa = null;

    /** tolak | cairkan */
    public string $aksi = '';

    public string $isian = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', Reimbursement::class);
    }

    /** @return array<string, string> */
    public function getListeners(): array
    {
        $id = auth()->id();

        return [
            "echo-private:pengguna.{$id},.reimbursement.status-berubah" => '$refresh',
            'echo-private:utama,.reimbursement.status-berubah' => '$refresh',
        ];
    }

    /** Membuka/menutup rincian data pengajuan agar Utama dapat memeriksanya sebelum memutuskan. */
    public function periksa(int $id): void
    {
        $this->diperiksa = $this->diperiksa === $id ? null : $id;

        if ($this->terbuka !== $id) {
            $this->tutupPanel();
        }
    }

    public function bukaPanel(int $id, string $aksi): void
    {
        $this->terbuka = $id;
        $this->aksi = $aksi;
        $this->isian = '';
        $this->resetValidation();
    }

    public function tutupPanel(): void
    {
        $this->reset('terbuka', 'aksi', 'isian');
    }

    public function setujui(int $id): void
    {
        $this->jalankan(function () use ($id) {
            app(ReimbursementService::class)->putuskan(auth()->user(), Reimbursement::findOrFail($id), 'setujui');
        }) && $this->sukses('Reimbursement disetujui. Lanjutkan dengan mencatat pencairan dana.');
    }

    public function tolak(): void
    {
        $this->validate(['isian' => ['required', 'string', 'max:1000']], ['isian.required' => 'Alasan penolakan wajib diisi.']);

        if ($this->jalankan(function () {
            app(ReimbursementService::class)->putuskan(auth()->user(), Reimbursement::findOrFail($this->terbuka), 'tolak', $this->isian);
        })) {
            $this->tutupPanel();
            $this->sukses('Reimbursement ditolak.');
        }
    }

    public function cairkan(): void
    {
        $this->validate(['isian' => ['required', 'string', 'max:60']], ['isian.required' => 'Nomor bukti pencairan wajib diisi.']);

        if ($this->jalankan(function () {
            app(ReimbursementService::class)->cairkan(auth()->user(), Reimbursement::findOrFail($this->terbuka), $this->isian);
        })) {
            $this->tutupPanel();
            $this->sukses('Pencairan dana dicatat.');
        }
    }

    public function render(): View
    {
        $user = auth()->user();

        $daftar = Reimbursement::query()
            ->with(['kegiatan:id_kegiatan,nama_kegiatan', 'pengaju:id_user,nama_lengkap', 'penyetuju:id_user,nama_lengkap', 'pencair:id_user,nama_lengkap', 'detail'])
            ->when(! $user->isUtama(), fn ($q) => $q->where('id_user', $user->id_user))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->latest('id_reimbursement')
            ->limit(30)
            ->get();

        $rincianDiperiksa = collect();
        if ($this->diperiksa !== null) {
            $rincianDiperiksa = \App\Models\DetailReimbursement::query()
                ->where('id_reimbursement', $this->diperiksa)
                ->orderBy('id_rab')->orderBy('no_rincian')
                ->get()
                ->map(function ($d) {
                    $r = $d->rincian;
                    $r?->loadMissing('kategori');

                    return [
                        'id_rab' => $d->id_rab,
                        'no_rincian' => $d->no_rincian,
                        'uraian' => $r?->uraian ?? '—',
                        'kategori' => $r?->kategori?->nama_kategori ?? '—',
                        'jumlah' => (float) $d->jumlah,
                        'keterangan' => $d->keterangan,
                        'ada_bukti' => $d->path_bukti !== null,
                    ];
                });
        }

        return view('livewire.reimbursement.daftar', [
            'rincianDiperiksa' => $rincianDiperiksa,
            'daftar' => $daftar,
            'sebagaiUtama' => $user->isUtama(),
            'pilihanStatus' => ReimbursementStatus::cases(),
        ]);
    }
}
