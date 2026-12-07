<?php

namespace App\Livewire\Akun;

use App\Services\PenggunaService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Halaman "Akun Saya": ubah nama dan kata sandi sendiri (AK-03: kata sandi disimpan sebagai hash bergaram). */
#[Title('Akun Saya')]
class Saya extends Component
{
    public string $namaLengkap = '';

    public string $password_saat_ini = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $this->namaLengkap = auth()->user()->nama_lengkap;
    }

    public function simpan(): void
    {
        $this->validate([
            'namaLengkap' => ['required', 'string', 'max:120'],
            // Kata sandi saat ini wajib hanya bila hendak menggantinya.
            'password_saat_ini' => ['required_with:password', 'nullable', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::min(10)->letters()->mixedCase()->numbers()],
        ], [
            'password_saat_ini.required_with' => 'Masukkan kata sandi saat ini untuk menggantinya.',
            'password_saat_ini.current_password' => 'Kata sandi saat ini salah.',
        ], ['namaLengkap' => 'nama lengkap', 'password' => 'kata sandi baru']);

        app(PenggunaService::class)->perbaruiAkunSendiri(auth()->user(), $this->namaLengkap, $this->password ?: null);

        $this->reset('password_saat_ini', 'password', 'password_confirmation');
        $this->dispatch('toast', tipe: 'sukses', pesan: 'Akun diperbarui.');
    }

    public function render(): View
    {
        return view('livewire.akun.saya', ['user' => auth()->user()]);
    }
}
