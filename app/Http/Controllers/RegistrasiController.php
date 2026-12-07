<?php

namespace App\Http\Controllers;

use App\Services\PenggunaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Pendaftaran akun mandiri. Akun baru SELALU berperan Cabang (peran Utama hanya diberikan oleh Utama) dan, secara bawaan,
 * menunggu persetujuan Utama sebelum dapat masuk (config/syntera.php).
 */
class RegistrasiController extends Controller
{
    public function formDaftar(): View
    {
        return view('auth.register', ['perluPersetujuan' => config('syntera.registrasi_perlu_persetujuan')]);
    }

    public function daftar(Request $request, PenggunaService $layanan): RedirectResponse
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->mixedCase()->numbers()],
        ]);

        $layanan->daftarMandiri($data);

        return redirect()->route('login')->with('status', config('syntera.registrasi_perlu_persetujuan')
            ? 'Pendaftaran berhasil. Akun Anda menunggu persetujuan Utama.'
            : 'Pendaftaran berhasil. Silakan masuk.');
    }
}
