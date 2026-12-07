<?php

namespace App\Livewire\Pengguna;

use App\Enums\Peran;
use App\Livewire\Concerns\MenanganiAturan;
use App\Models\User;
use App\Services\PenggunaService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Manajemen akun pengguna dan peran Cabang/Utama (KF-052). */
#[Title('Manajemen Pengguna')]
class Kelola extends Component
{
    use MenanganiAturan;

    public string $cari = '';

    public bool $formTerbuka = false;

    public ?int $idSunting = null;

    public string $namaLengkap = '';

    public string $email = '';

    public string $peran = 'Cabang';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        Gate::authorize('sebagai-utama');
    }

    public function baru(): void
    {
        $this->resetForm();
        $this->formTerbuka = true;
    }

    public function sunting(int $id): void
    {
        $user = User::findOrFail($id);

        $this->resetForm();
        $this->idSunting = $user->id_user;
        $this->namaLengkap = $user->nama_lengkap;
        $this->email = $user->email;
        $this->peran = $user->getRoleNames()->first() ?? 'Cabang';
        $this->formTerbuka = true;
    }

    public function tutup(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset('formTerbuka', 'idSunting', 'namaLengkap', 'email', 'peran', 'password', 'password_confirmation');
        $this->peran = 'Cabang';
        $this->resetValidation();
    }

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        $sandi = Password::min(10)->letters()->mixedCase()->numbers();

        return [
            'namaLengkap' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->idSunting, 'id_user')],
            'peran' => ['required', Rule::in(array_column(Peran::cases(), 'value'))],
            'password' => $this->idSunting
                ? ['nullable', 'confirmed', $sandi]
                : ['required', 'confirmed', $sandi],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return ['namaLengkap' => 'nama lengkap', 'password' => 'kata sandi'];
    }

    public function simpan(): void
    {
        $this->validate();

        $berhasil = $this->jalankan(function () {
            $layanan = app(PenggunaService::class);
            $data = [
                'nama_lengkap' => $this->namaLengkap,
                'email' => $this->email,
                'peran' => $this->peran,
                'password' => $this->password ?: null,
            ];

            $this->idSunting
                ? $layanan->perbarui(auth()->user(), User::findOrFail($this->idSunting), $data)
                : $layanan->buat(auth()->user(), $data);
        });

        if ($berhasil) {
            $this->sukses($this->idSunting ? 'Akun diperbarui.' : 'Akun dibuat.');
            $this->resetForm();
        }
    }

    public function setujuiPendaftaran(int $id): void
    {
        if ($this->jalankan(fn () => app(PenggunaService::class)->setujuiPendaftaran(auth()->user(), User::findOrFail($id)))) {
            $this->sukses('Pendaftaran disetujui. Akun sudah dapat masuk.');
        }
    }

    public function alihkanStatus(int $id): void
    {
        $user = User::findOrFail($id);

        if ($this->jalankan(fn () => app(PenggunaService::class)->ubahStatus(auth()->user(), $user, ! $user->is_aktif))) {
            $this->sukses($user->fresh()->is_aktif ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
        }
    }

    public function render(): View
    {
        return view('livewire.pengguna.kelola', [
            'daftar' => User::query()
                ->with('roles:id,name')
                ->when($this->cari !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->where('nama_lengkap', 'like', '%'.$this->cari.'%')
                    ->orWhere('email', 'like', '%'.$this->cari.'%')))
                ->orderByDesc('menunggu_persetujuan') // pendaftar baru di paling atas
                ->orderBy('nama_lengkap')
                ->get(),
            'pilihanPeran' => Peran::cases(),
        ]);
    }
}
