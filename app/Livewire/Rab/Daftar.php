<?php

namespace App\Livewire\Rab;

use App\Enums\RabStatus;
use App\Livewire\Concerns\MenanganiAturan;
use App\Models\PengajuanRab;
use App\Services\RabService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Daftar RAB: Cabang memantau status (KF-011, KB-02); Utama memeriksa RAB yang diajukan (KF-013). */
#[Title('Daftar RAB')]
class Daftar extends Component
{
    use MenanganiAturan;
    use WithPagination;

    /** id RAB yang rinciannya sedang dibuka (diperiksa) */
    public ?int $diperiksa = null;

    /** catatan saran untuk keputusan Revisi */
    public string $catatan = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $cari = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', PengajuanRab::class);

        // Utama langsung melihat antrean yang perlu diperiksa.
        $user = auth()->user();
        if ($this->status === '' && $user->isUtama() && ! $user->isCabang() && ! request()->has('status')) {
            $this->status = RabStatus::Diajukan->value;
        }
    }

    /** Membuka/menutup rincian RAB agar dapat diperiksa langsung di daftar, tanpa pindah halaman. */
    public function periksa(int $id): void
    {
        $this->diperiksa = $this->diperiksa === $id ? null : $id;
        $this->catatan = '';
        $this->resetValidation();
    }

    /** @param  'setujui'|'kembalikan'  $keputusan */
    public function putuskan(int $id, string $keputusan): void
    {
        if ($keputusan !== 'setujui') {
            $this->validate(['catatan' => ['required', 'string', 'max:1000']], [
                'catatan.required' => 'Catatan wajib diisi saat meminta revisi RAB.',
            ]);
        }

        $berhasil = $this->jalankan(function () use ($id, $keputusan) {
            app(RabService::class)->putuskan(auth()->user(), PengajuanRab::findOrFail($id), $keputusan, $this->catatan ?: null);
        });

        if ($berhasil) {
            $this->catatan = '';
            $this->diperiksa = null;
            $this->sukses('Keputusan tersimpan: '.PengajuanRab::findOrFail($id)->status->label().'.');
        }
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingCari(): void
    {
        $this->resetPage();
    }

    /** @return array<string, string> */
    public function getListeners(): array
    {
        $user = auth()->user();

        return [
            "echo-private:pengguna.{$user->id_user},.rab.status-berubah" => '$refresh',
            'echo-private:utama,.rab.status-berubah' => '$refresh',
        ];
    }

    public function render(): View
    {
        $user = auth()->user();
        $hanyaUtama = $user->isUtama() && ! $user->isCabang();

        $rab = PengajuanRab::query()
            ->with(['kegiatan:id_kegiatan,nama_kegiatan,status', 'pengaju:id_user,nama_lengkap', 'ringkasanTotal'])
            ->when($hanyaUtama, fn ($q) => $q->where('status', '!=', RabStatus::Draf->value))
            // "Dibatalkan" mencakup semua RAB milik kegiatan yang dibatalkan; status lain tidak memuat RAB kegiatan batal.
            ->when($this->status === RabStatus::Dibatalkan->value, fn ($q) => $q->where(fn ($w) => $w
                ->where('status', RabStatus::Dibatalkan->value)
                ->orWhereHas('kegiatan', fn ($k) => $k->where('status', \App\Enums\KegiatanStatus::Dibatalkan->value))))
            ->when($this->status !== '' && $this->status !== RabStatus::Dibatalkan->value, fn ($q) => $q
                ->where('status', $this->status)
                ->whereDoesntHave('kegiatan', fn ($k) => $k->where('status', \App\Enums\KegiatanStatus::Dibatalkan->value)))
            ->when($this->cari !== '', fn ($q) => $q->whereHas('kegiatan', fn ($k) => $k->where('nama_kegiatan', 'like', '%'.$this->cari.'%')))
            ->latest('id_rab')
            ->simplePaginate(10);

        $rabDiperiksa = null;
        $izin = null;
        if ($this->diperiksa !== null) {
            $rabDiperiksa = PengajuanRab::query()->with(['kegiatan', 'pengaju', 'penyetuju', 'rincian.kategori'])->find($this->diperiksa);
            $izin = $rabDiperiksa ? Gate::inspect('putuskan', $rabDiperiksa) : null;
        }

        return view('livewire.rab.daftar', [
            'rabDiperiksa' => $rabDiperiksa,
            'riwayat' => $rabDiperiksa ? PengajuanRab::query()->where('id_kegiatan', $rabDiperiksa->id_kegiatan)->orderBy('versi')->get() : collect(),
            'dapatMemutuskan' => $izin?->allowed() ?? false,
            'alasanTidakBisa' => $izin && $izin->denied() && $rabDiperiksa->status === RabStatus::Diajukan && auth()->user()->isUtama() ? $izin->message() : null,
            'daftar' => $rab,
            'pilihanStatus' => $hanyaUtama
                ? array_filter(RabStatus::cases(), fn (RabStatus $s) => $s !== RabStatus::Draf)
                : RabStatus::cases(),
            'hanyaUtama' => $hanyaUtama,
        ]);
    }
}
