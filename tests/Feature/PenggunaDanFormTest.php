<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Enums\ReimbursementStatus;
use App\Exceptions\AturanBisnisException;
use App\Livewire\Akun\Saya;
use App\Livewire\Pengguna\Kelola;
use App\Livewire\Reimbursement\Ajukan;
use App\Livewire\Sponsor\Penerimaan;
use App\Models\JejakAudit;
use App\Models\PenerimaanDanaSponsor;
use App\Models\Reimbursement;
use App\Models\Sponsor;
use App\Models\User;
use App\Services\PenggunaService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class PenggunaDanFormTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private const SANDI = 'RahasiaKuat123';

    // ---- Manajemen pengguna (KF-052) ----

    public function test_utama_membuat_akun_dengan_peran_dan_sandi_ter_hash(): void
    {
        $utama = $this->pengguna(Peran::Utama);

        $baru = app(PenggunaService::class)->buat($utama, [
            'nama_lengkap' => 'Ayu Lestari', 'email' => 'ayu@cabang.test', 'password' => self::SANDI, 'peran' => 'Cabang',
        ]);

        $this->assertTrue($baru->isCabang());
        $this->assertFalse($baru->isUtama());
        $this->assertNotSame(self::SANDI, $baru->password); // AK-03
        $this->assertTrue(Hash::check(self::SANDI, $baru->password));
        $this->assertNotNull(JejakAudit::where('aksi', 'pengguna.dibuat')->first());
        $this->assertStringNotContainsString(self::SANDI, json_encode(JejakAudit::all()->toArray()));
    }

    public function test_cabang_tidak_dapat_mengelola_akun(): void
    {
        $this->expectException(AuthorizationException::class);

        app(PenggunaService::class)->buat($this->pengguna(Peran::Cabang), [
            'nama_lengkap' => 'X', 'email' => 'x@test.test', 'password' => self::SANDI, 'peran' => 'Utama',
        ]);
    }

    public function test_tidak_dapat_menonaktifkan_atau_mengubah_peran_diri_sendiri(): void
    {
        $utama = $this->pengguna(Peran::Utama);
        $layanan = app(PenggunaService::class);

        try {
            $layanan->ubahStatus($utama, $utama, false);
            $this->fail('Seharusnya ditolak.');
        } catch (AturanBisnisException $e) {
            $this->assertSame('KF-052', $e->kode);
        }

        $this->expectException(AturanBisnisException::class);
        $layanan->perbarui($utama, $utama, ['nama_lengkap' => $utama->nama_lengkap, 'email' => $utama->email, 'peran' => 'Cabang']);
    }

    public function test_utama_menonaktifkan_akun_lain_yang_lalu_tidak_dapat_masuk(): void
    {
        $utama = $this->pengguna(Peran::Utama);
        $cabang = $this->pengguna(Peran::Cabang);

        app(PenggunaService::class)->ubahStatus($utama, $cabang, false);

        $this->assertFalse($cabang->fresh()->is_aktif);
        $this->post(route('login.proses'), ['email' => $cabang->email, 'password' => 'kata-sandi-uji-123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_akun_yang_dinonaktifkan_dikeluarkan_dari_sesi_berjalan(): void
    {
        $utama = $this->pengguna(Peran::Utama);
        $cabang = $this->pengguna(Peran::Cabang);

        $this->actingAs($cabang)->get(route('dasbor.cabang'))->assertOk();
        app(PenggunaService::class)->ubahStatus($utama, $cabang, false);

        $this->actingAs($cabang->fresh())->get(route('dasbor.cabang'))->assertRedirect(route('login'));
    }

    public function test_pengelolaan_akun_lewat_halaman_dengan_validasi_sandi(): void
    {
        $utama = $this->pengguna(Peran::Utama);

        Livewire::actingAs($utama)->test(Kelola::class)
            ->call('baru')
            ->set('namaLengkap', 'Dimas Pratama')
            ->set('email', 'dimas@cabang.test')
            ->set('peran', 'Cabang')
            ->set('password', 'lemah')
            ->set('password_confirmation', 'lemah')
            ->call('simpan')
            ->assertHasErrors(['password']);

        Livewire::actingAs($utama)->test(Kelola::class)
            ->call('baru')
            ->set('namaLengkap', 'Dimas Pratama')
            ->set('email', 'dimas@cabang.test')
            ->set('peran', 'Cabang')
            ->set('password', self::SANDI)
            ->set('password_confirmation', self::SANDI)
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSee('Dimas Pratama');

        $this->assertTrue(User::where('email', 'dimas@cabang.test')->first()->isCabang());
    }

    public function test_email_harus_unik(): void
    {
        $utama = $this->pengguna(Peran::Utama);
        $ada = $this->pengguna(Peran::Cabang);

        Livewire::actingAs($utama)->test(Kelola::class)->call('baru')
            ->set('namaLengkap', 'Dobel')->set('email', $ada->email)->set('peran', 'Cabang')
            ->set('password', self::SANDI)->set('password_confirmation', self::SANDI)
            ->call('simpan')->assertHasErrors(['email']);
    }

    public function test_halaman_pengguna_hanya_untuk_utama(): void
    {
        $this->actingAs($this->pengguna(Peran::Cabang))->get(route('pengguna.kelola'))->assertForbidden();
        $this->actingAs($this->pengguna(Peran::Utama))->get(route('pengguna.kelola'))->assertOk()->assertSee('Manajemen Pengguna');
    }

    public function test_akun_saya_mengganti_sandi_dengan_sandi_lama_yang_benar(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);

        Livewire::actingAs($cabang)->test(Saya::class)
            ->set('password', self::SANDI)->set('password_confirmation', self::SANDI)
            ->call('simpan')->assertHasErrors(['password_saat_ini']);

        Livewire::actingAs($cabang)->test(Saya::class)
            ->set('password_saat_ini', 'kata-sandi-uji-123')
            ->set('password', self::SANDI)->set('password_confirmation', self::SANDI)
            ->call('simpan')->assertHasNoErrors();

        $this->assertTrue(Hash::check(self::SANDI, $cabang->fresh()->password));
    }

    // ---- Pengajuan reimbursement (KF-030) ----

    public function test_cabang_mengajukan_reimbursement_dengan_bukti_lewat_halaman(): void
    {
        Storage::fake('local');
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan();
        $this->rabDisetujui($kegiatan, $cabang, $this->pengguna(Peran::Utama), [$this->baris($this->kategori(), 'Konsumsi', 1, 3000000)]);

        Livewire::actingAs($cabang)->test(Ajukan::class)
            ->set('idKegiatan', $kegiatan->id_kegiatan)
            ->set('namaBank', 'Bank Mandiri')
            ->set('noRekening', '1230009876543')
            ->set('detail', [['no_rincian' => 1, 'jumlah' => 1000000, 'keterangan' => 'Konsumsi', 'bukti' => null]])
            ->set('detail.0.bukti', UploadedFile::fake()->image('bukti.jpg'))
            ->assertSee('Rp1.000.000')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('reimbursement.daftar'));

        $r = Reimbursement::first();
        $this->assertSame(ReimbursementStatus::Diajukan, $r->status);
        $this->assertSame('1000000.00', (string) $r->total_diajukan);
        Storage::disk('local')->assertExists($r->detail->first()->path_bukti);
    }

    public function test_pengajuan_reimbursement_tanpa_bukti_ditolak(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan();
        $this->rabDisetujui($kegiatan, $cabang, $this->pengguna(Peran::Utama), [$this->baris($this->kategori(), 'Konsumsi', 1, 3000000)]);

        Livewire::actingAs($cabang)->test(Ajukan::class)
            ->set('idKegiatan', $kegiatan->id_kegiatan)->set('namaBank', 'Bank X')->set('noRekening', '1234567890')
            ->set('detail', [['no_rincian' => 1, 'jumlah' => 100000, 'keterangan' => '', 'bukti' => null]])
            ->call('simpan')
            ->assertHasErrors(['detail.0.bukti']);

        $this->assertSame(0, Reimbursement::count());
    }

    public function test_halaman_ajukan_hanya_untuk_cabang(): void
    {
        $this->actingAs($this->pengguna(Peran::Utama))->get(route('reimbursement.ajukan'))->assertForbidden();
        $this->actingAs($this->pengguna(Peran::Cabang))->get(route('reimbursement.ajukan'))->assertOk();
    }

    // ---- Dana sponsor (KF-040) ----

    public function test_utama_mencatat_dana_sponsor_baru_sebagai_liabilitas(): void
    {
        $utama = $this->pengguna(Peran::Utama);
        $kegiatan = $this->kegiatan();

        Livewire::actingAs($utama)->test(Penerimaan::class)
            ->set('sponsorBaru', true)
            ->set('namaSponsorBaru', 'PT Nusantara Sehat Sejahtera')
            ->set('teleponSponsorBaru', '021-5290101')
            ->set('idKegiatan', $kegiatan->id_kegiatan)
            ->set('tglTerima', now()->toDateString())
            ->set('jumlah', '10000000')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSee('Posisi dana sponsor')
            ->assertSee('Rp10.000.000');

        $sponsor = Sponsor::first();
        $this->assertSame('PT Nusantara Sehat Sejahtera', $sponsor->nama_sponsor);
        $this->assertSame('021-5290101', $sponsor->telepon->first()->no_telp);
        $this->assertSame('10000000.00', (string) PenerimaanDanaSponsor::first()->jumlah_diterima);
        // Belum ada biaya terealisasi -> seluruhnya masih liabilitas (AB-10).
        $this->assertSame(10000000.0, $kegiatan->danaSponsorDiMuka());
    }

    public function test_halaman_sponsor_hanya_untuk_utama(): void
    {
        $this->actingAs($this->pengguna(Peran::Cabang))->get(route('sponsor.halaman'))->assertForbidden();
        $this->actingAs($this->pengguna(Peran::Utama))->get(route('sponsor.halaman'))->assertOk()->assertSee('Dana Sponsor');
    }

    public function test_navigasi_utama_memuat_menu_baru(): void
    {
        $this->actingAs($this->pengguna(Peran::Utama))->get(route('dasbor.utama'))
            ->assertOk()->assertSee('Verifikasi Reimbursement')->assertSee('Sponsor & Dana Masuk')->assertSee('Akun Pengguna')->assertDontSee('Akun Perkiraan');
        $this->assertTrue(Auth::check());
    }
}
