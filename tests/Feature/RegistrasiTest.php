<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Livewire\Notifikasi;
use App\Livewire\Pengguna\Kelola;
use App\Models\JejakAudit;
use App\Models\User;
use App\Services\PenggunaService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class RegistrasiTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private const SANDI = 'RahasiaKuat123';

    private function data(array $o = []): array
    {
        return array_merge([
            'nama_lengkap' => 'Anisa Nur',
            'email' => 'anisa@cabang.test',
            'password' => self::SANDI,
            'password_confirmation' => self::SANDI,
        ], $o);
    }

    public function test_halaman_masuk_dan_daftar_saling_terhubung_dan_berbahasa_indonesia(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Masuk dengan akun Cabang atau Utama untuk melanjutkan.')->assertSee(route('registrasi'), false);
        $this->get(route('registrasi'))->assertOk()->assertSee('Buat akun baru sebagai petugas Cabang.')->assertSee(route('login'), false);
    }

    public function test_pendaftaran_membuat_akun_cabang_yang_menunggu_persetujuan(): void
    {
        $this->post(route('registrasi.proses'), $this->data())
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Pendaftaran berhasil. Akun Anda menunggu persetujuan Utama.');

        $user = User::where('email', 'anisa@cabang.test')->first();
        $this->assertTrue($user->isCabang());
        $this->assertFalse($user->isUtama());
        $this->assertFalse($user->is_aktif);
        $this->assertTrue($user->menunggu_persetujuan);
        $this->assertNotSame(self::SANDI, $user->password); // AK-03
        $this->assertNotNull(JejakAudit::where('aksi', 'pengguna.mendaftar')->first());
    }

    public function test_pendaftar_tidak_dapat_memilih_peran_utama(): void
    {
        $this->pengguna(Peran::Utama); // memastikan peran tersedia

        $this->post(route('registrasi.proses'), $this->data(['peran' => 'Utama', 'is_aktif' => 1, 'menunggu_persetujuan' => 0]));

        $user = User::where('email', 'anisa@cabang.test')->first();
        $this->assertSame(['Cabang'], $user->getRoleNames()->all());
        $this->assertFalse($user->is_aktif);
    }

    public function test_akun_menunggu_persetujuan_belum_dapat_masuk_dan_pesannya_jelas(): void
    {
        $this->post(route('registrasi.proses'), $this->data());

        $this->post(route('login.proses'), ['email' => 'anisa@cabang.test', 'password' => self::SANDI])
            ->assertSessionHasErrors(['email' => 'Akun Anda masih menunggu persetujuan Utama.']);
        $this->assertGuest();

        // Kata sandi salah tidak membocorkan status akun.
        $this->post(route('login.proses'), ['email' => 'anisa@cabang.test', 'password' => 'salah-salah-1'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
    }

    public function test_utama_menyetujui_pendaftaran_lalu_pendaftar_dapat_masuk(): void
    {
        $utama = $this->pengguna(Peran::Utama);
        $this->post(route('registrasi.proses'), $this->data());
        $pendaftar = User::where('email', 'anisa@cabang.test')->first();

        app(PenggunaService::class)->setujuiPendaftaran($utama, $pendaftar);

        $this->assertTrue($pendaftar->fresh()->is_aktif);
        $this->assertFalse($pendaftar->fresh()->menunggu_persetujuan);
        $this->post(route('login.proses'), ['email' => 'anisa@cabang.test', 'password' => self::SANDI])
            ->assertRedirect(route('beranda'));
        $this->assertAuthenticatedAs($pendaftar->fresh());
        $this->assertNotNull(JejakAudit::where('aksi', 'pengguna.pendaftaran_disetujui')->first());
    }

    public function test_hanya_utama_yang_dapat_menyetujui_pendaftaran(): void
    {
        $this->post(route('registrasi.proses'), $this->data());
        $pendaftar = User::where('email', 'anisa@cabang.test')->first();

        $this->expectException(AuthorizationException::class);
        app(PenggunaService::class)->setujuiPendaftaran($this->pengguna(Peran::Cabang), $pendaftar);
    }

    public function test_pendaftaran_dapat_langsung_aktif_lewat_konfigurasi(): void
    {
        config(['syntera.registrasi_perlu_persetujuan' => false]);

        $this->post(route('registrasi.proses'), $this->data())
            ->assertSessionHas('status', 'Pendaftaran berhasil. Silakan masuk.');

        $this->assertTrue(User::where('email', 'anisa@cabang.test')->first()->is_aktif);
        $this->post(route('login.proses'), ['email' => 'anisa@cabang.test', 'password' => self::SANDI])->assertRedirect(route('beranda'));
    }

    public function test_validasi_pendaftaran_berpesan_indonesia(): void
    {
        $this->pengguna(Peran::Cabang)->update(['email' => 'anisa@cabang.test']);

        $respons = $this->from(route('registrasi'))->post(route('registrasi.proses'), $this->data(['nama_lengkap' => '', 'password' => 'lemah', 'password_confirmation' => 'beda']));

        $respons->assertRedirect(route('registrasi'));
        $respons->assertSessionHasErrors(['nama_lengkap', 'password']);
        $this->assertSame('Nama lengkap wajib diisi.', session('errors')->first('nama_lengkap'));
        $this->assertStringContainsString('Konfirmasi kata sandi tidak cocok.', implode(' ', session('errors')->get('password')));

        $this->post(route('registrasi.proses'), $this->data())->assertSessionHasErrors(['email']);
        $this->assertSame('Email sudah dipakai.', session('errors')->first('email'));
    }

    public function test_kata_sandi_lemah_ditolak_dengan_pesan_jelas(): void
    {
        $this->post(route('registrasi.proses'), $this->data(['password' => 'abcdefghij', 'password_confirmation' => 'abcdefghij']))
            ->assertSessionHasErrors(['password']);

        $pesan = implode(' ', session('errors')->get('password'));
        $this->assertStringContainsString('huruf besar dan huruf kecil', $pesan);
        $this->assertStringContainsString('angka', $pesan);
        $this->assertSame(0, User::count());
    }

    public function test_pendaftaran_dibatasi_laju(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('registrasi.proses'), $this->data(['email' => "u{$i}@cabang.test"]));
        }

        $this->post(route('registrasi.proses'), $this->data(['email' => 'u9@cabang.test']))->assertStatus(429);
    }

    public function test_pengguna_yang_sudah_masuk_tidak_melihat_halaman_daftar(): void
    {
        $this->actingAs($this->pengguna(Peran::Cabang))->get(route('registrasi'))->assertRedirect();
    }

    public function test_halaman_pengguna_menampilkan_pendaftar_dan_utama_menyetujuinya(): void
    {
        $utama = $this->pengguna(Peran::Utama);
        $this->post(route('registrasi.proses'), $this->data());
        $pendaftar = User::where('email', 'anisa@cabang.test')->first();

        Livewire::actingAs($utama)->test(Kelola::class)
            ->assertSee('Menunggu persetujuan')
            ->assertSee('Setujui')
            ->call('setujuiPendaftaran', $pendaftar->id_user)
            ->assertDispatched('toast', tipe: 'sukses', pesan: 'Pendaftaran disetujui. Akun sudah dapat masuk.')
            ->assertDontSee('Menunggu persetujuan');

        $this->assertTrue($pendaftar->fresh()->is_aktif);
    }

    public function test_notifikasi_utama_memuat_pendaftaran_baru(): void
    {
        $utama = $this->pengguna(Peran::Utama);
        $this->post(route('registrasi.proses'), $this->data());

        Livewire::actingAs($utama)->test(Notifikasi::class)
            ->assertSee('Pendaftaran akun Anisa Nur menunggu persetujuan');
    }

    public function test_akun_dinonaktifkan_mendapat_pesan_khusus_setelah_kata_sandi_benar(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $cabang->update(['is_aktif' => false]);

        $this->post(route('login.proses'), ['email' => $cabang->email, 'password' => 'kata-sandi-uji-123'])
            ->assertSessionHasErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi Utama.']);
    }
}
