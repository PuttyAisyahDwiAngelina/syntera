<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/** Masuk/keluar. AK-03: sesi berakhir setelah 30 menit tanpa aktivitas (SESSION_LIFETIME). */
class AuthController extends Controller
{
    public function formMasuk(): View
    {
        return view('auth.login');
    }

    public function masuk(Request $request): RedirectResponse
    {
        $kredensial = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Status akun hanya diberitahukan setelah kata sandi benar, agar email tidak dapat ditebak.
        $pengguna = User::query()->where('email', $kredensial['email'])->first();
        if ($pengguna !== null && Hash::check($kredensial['password'], $pengguna->password)) {
            if ($pengguna->menunggu_persetujuan) {
                return $this->gagal($request, 'Akun Anda masih menunggu persetujuan Utama.');
            }
            if (! $pengguna->is_aktif) {
                return $this->gagal($request, 'Akun Anda dinonaktifkan. Hubungi Utama.');
            }
        }

        if (! Auth::attempt([...$kredensial, 'is_aktif' => true], $request->boolean('ingat'))) {
            return $this->gagal($request, 'Email atau kata sandi salah.');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('beranda'));
    }

    public function keluar(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function gagal(Request $request, string $pesan): RedirectResponse
    {
        return back()->withInput($request->only('email'))->withErrors(['email' => $pesan]);
    }
}
