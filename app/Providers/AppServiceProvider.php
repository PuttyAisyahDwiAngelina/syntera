<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Gate peran dipakai oleh service agar aturan peran tetap berlaku walau dipanggil di luar HTTP.
        Gate::define('sebagai-cabang', fn (User $user): Response => $user->is_aktif && $user->isCabang()
            ? Response::allow()
            : Response::deny('Tindakan ini hanya untuk petugas Cabang.'));

        // Data induk (akun, kategori, kegiatan, vendor) dikelola kedua peran (PRD KF-050, KF-051).
        Gate::define('kelola-master', fn (User $user): Response => $user->is_aktif && ($user->isCabang() || $user->isUtama())
            ? Response::allow()
            : Response::deny('Anda tidak berwenang mengelola data induk.'));

        Gate::define('sebagai-utama', fn (User $user): Response => $user->is_aktif && $user->isUtama()
            ? Response::allow()
            : Response::deny('Tindakan ini hanya untuk Utama.'));
    }
}
