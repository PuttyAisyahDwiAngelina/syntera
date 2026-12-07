<?php

namespace App\Livewire\Master;

use App\Enums\KegiatanStatus;
use App\Livewire\Concerns\MenanganiAturan;
use App\Models\Kegiatan;
use App\Services\MasterDataService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Data induk kegiatan: nama, tahun, rentang pelaksanaan, dan status. */
#[Title('Data Kegiatan')]
class DataKegiatan extends Component
{
    use MenanganiAturan;

    #[Url(except: '')]
    public string $cari = '';

    #[Url(except: '')]
    public string $status = '';

    public bool $formTerbuka = false;

    public ?int $idSunting = null;

    public string $nama = '';

    public string $deskripsi = '';

    public string $tahun = '';

    public string $mulai = '';

    public string $selesai = '';

    public string $statusForm = 'direncanakan';

    public function mount(): void
    {
        Gate::authorize('kelola-master');
    }

    public function baru(): void
    {
        $this->resetForm();
        $this->tahun = (string) now()->year;
        $this->formTerbuka = true;
    }

    public function sunting(int $id): void
    {
        $k = Kegiatan::findOrFail($id);

        $this->resetForm();
        $this->idSunting = $k->id_kegiatan;
        $this->nama = $k->nama_kegiatan;
        $this->deskripsi = (string) $k->deskripsi;
        $this->tahun = (string) $k->tahun;
        $this->mulai = $k->tgl_mulai->toDateString();
        $this->selesai = $k->tgl_selesai->toDateString();
        $this->statusForm = $k->status->value;
        $this->formTerbuka = true;
    }

    public function tutup(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset('formTerbuka', 'idSunting', 'nama', 'deskripsi', 'tahun', 'mulai', 'selesai');
        $this->statusForm = 'direncanakan';
        $this->resetValidation();
    }

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'mulai' => ['required', 'date'],
            'selesai' => ['required', 'date', 'after_or_equal:mulai'],
            'statusForm' => ['required', Rule::in(array_column(KegiatanStatus::cases(), 'value'))],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return ['nama' => 'nama kegiatan', 'mulai' => 'tanggal mulai', 'selesai' => 'tanggal selesai', 'statusForm' => 'status'];
    }

    public function simpan(): void
    {
        $this->validate();

        $berhasil = $this->jalankan(function () {
            app(MasterDataService::class)->simpanKegiatan(
                auth()->user(),
                $this->idSunting ? Kegiatan::findOrFail($this->idSunting) : null,
                [
                    'nama_kegiatan' => $this->nama,
                    'deskripsi' => $this->deskripsi,
                    'tahun' => $this->tahun,
                    'tgl_mulai' => $this->mulai,
                    'tgl_selesai' => $this->selesai,
                    'status' => $this->statusForm,
                ]
            );
        });

        if ($berhasil) {
            $this->sukses($this->idSunting ? 'Kegiatan diperbarui.' : 'Kegiatan ditambahkan.');
            $this->resetForm();
        }
    }

    /** Mengubah status langsung dari dropdown pada tabel. */
    public function ubahStatus(int $id, string $status): void
    {
        $hasil = null;

        $berhasil = $this->jalankan(function () use ($id, $status, &$hasil) {
            $hasil = app(MasterDataService::class)->ubahStatusKegiatan(auth()->user(), Kegiatan::findOrFail($id), $status);
        });

        if ($berhasil && $hasil !== null) {
            $label = $hasil['kegiatan']->status->label();
            $jumlahRab = $hasil['kegiatan']->pengajuanRab()->count();
            $this->sukses($hasil['kegiatan']->status === \App\Enums\KegiatanStatus::Dibatalkan
                ? ($jumlahRab > 0 ? "Kegiatan dibatalkan. {$jumlahRab} RAB ditandai Dibatalkan dan tidak bisa direvisi." : 'Kegiatan dibatalkan.')
                : "Status kegiatan menjadi {$label}.");
        }
    }

    public function hapus(int $id): void
    {
        if ($this->jalankan(fn () => app(MasterDataService::class)->hapusKegiatan(auth()->user(), Kegiatan::findOrFail($id)))) {
            $this->sukses('Kegiatan dihapus.');
        }
    }

    public function render(): View
    {
        return view('livewire.master.data-kegiatan', [
            'daftar' => Kegiatan::query()
                ->withCount(['pengajuanRab', 'pengeluaran'])
                ->when($this->cari !== '', fn ($q) => $q->where('nama_kegiatan', 'like', '%'.$this->cari.'%'))
                ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
                ->orderByDesc('tgl_mulai')
                ->get(),
            'pilihanStatus' => KegiatanStatus::cases(),
        ]);
    }
}
