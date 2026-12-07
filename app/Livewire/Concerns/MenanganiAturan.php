<?php

namespace App\Livewire\Concerns;

use DomainException;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Di dalam permintaan Livewire, pelanggaran aturan bisnis (AturanBisnisException/DomainException) dan penolakan
 * Policy (mis. AB-03) ditampilkan sebagai toast, bukan halaman galat. Server tetap menjadi penegak aturan.
 */
trait MenanganiAturan
{
    /**
     * @param  callable():void  $aksi
     * @return bool true bila aksi berhasil
     */
    protected function jalankan(callable $aksi): bool
    {
        try {
            $aksi();

            return true;
        } catch (AuthorizationException|DomainException $e) {
            $this->dispatch('toast', tipe: 'galat', pesan: $e->getMessage());

            return false;
        }
    }

    protected function sukses(string $pesan): void
    {
        $this->dispatch('toast', tipe: 'sukses', pesan: $pesan);
    }
}
