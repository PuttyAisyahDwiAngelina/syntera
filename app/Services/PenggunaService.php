<?php

namespace App\Services;

use App\Enums\Peran;
use App\Exceptions\AturanBisnisException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * Manajemen akun pengguna dan peran Cabang/Utama (KF-052). Hanya Utama yang mengelola akun, agar petugas Cabang tidak dapat
 * membuat akun Utama untuk dirinya sendiri (menjaga pemisahan tugas RAB, AB-03).
 */
class PenggunaService
{
    public function __construct(private readonly AuditService $audit)
    {
    }

    /**
     * Pendaftaran mandiri dari halaman /daftar: peran selalu Cabang. Bila config syntera.registrasi_perlu_persetujuan
     * aktif, akun menunggu persetujuan Utama dan belum dapat masuk.
     *
     * @param  array{nama_lengkap:string,email:string,password:string}  $data
     */
    public function daftarMandiri(array $data): User
    {
        $perluPersetujuan = (bool) config('syntera.registrasi_perlu_persetujuan');

        return DB::transaction(function () use ($data, $perluPersetujuan) {
            $user = User::create([
                'nama_lengkap' => $data['nama_lengkap'],
                'email' => $data['email'],
                'password' => $data['password'],
                'is_aktif' => ! $perluPersetujuan,
                'menunggu_persetujuan' => $perluPersetujuan,
            ]);
            // Peran dijamin ada walau seeder belum dijalankan (instalasi baru).
            Role::findOrCreate(Peran::Cabang->value, 'web');
            $user->syncRoles([Peran::Cabang->value]);

            $this->audit->catat(null, 'pengguna.mendaftar', $user, null, $this->ringkas($user));

            return $user->refresh();
        });
    }

    /** Utama menyetujui pendaftaran mandiri: akun menjadi aktif dan dapat masuk. */
    public function setujuiPendaftaran(User $aktor, User $target): User
    {
        Gate::forUser($aktor)->authorize('sebagai-utama');

        return DB::transaction(function () use ($aktor, $target) {
            $terkini = User::query()->lockForUpdate()->findOrFail($target->id_user);

            if (! $terkini->menunggu_persetujuan) {
                throw new AturanBisnisException('Akun ini tidak sedang menunggu persetujuan.', 'KF-052');
            }

            $lama = $this->ringkas($terkini);
            $terkini->update(['is_aktif' => true, 'menunggu_persetujuan' => false]);

            $this->audit->catat($aktor, 'pengguna.pendaftaran_disetujui', $terkini, $lama, $this->ringkas($terkini));

            return $terkini->refresh();
        });
    }

    /**
     * @param  array{nama_lengkap:string,email:string,password:string,peran:string}  $data
     */
    public function buat(User $aktor, array $data): User
    {
        Gate::forUser($aktor)->authorize('sebagai-utama');

        return DB::transaction(function () use ($aktor, $data) {
            $user = User::create([
                'nama_lengkap' => $data['nama_lengkap'],
                'email' => $data['email'],
                'password' => $data['password'], // di-hash oleh cast 'hashed' (AK-03)
                'is_aktif' => true,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->syncRoles([Peran::from($data['peran'])->value]);

            $this->audit->catat($aktor, 'pengguna.dibuat', $user, null, $this->ringkas($user));

            return $user->refresh();
        });
    }

    /**
     * @param  array{nama_lengkap:string,email:string,peran:string,password?:?string}  $data
     */
    public function perbarui(User $aktor, User $target, array $data): User
    {
        Gate::forUser($aktor)->authorize('sebagai-utama');

        return DB::transaction(function () use ($aktor, $target, $data) {
            $terkini = User::query()->lockForUpdate()->findOrFail($target->id_user);
            $peranBaru = Peran::from($data['peran'])->value;
            $peranLama = $terkini->getRoleNames()->first();

            if ($peranLama !== $peranBaru) {
                if ($terkini->id_user === $aktor->id_user) {
                    throw new AturanBisnisException('Anda tidak dapat mengubah peran akun Anda sendiri.', 'KF-052');
                }
                $this->pastikanMasihAdaUtamaAktif($terkini, 'mengubah peran');
            }

            $lama = $this->ringkas($terkini);

            $terkini->fill(['nama_lengkap' => $data['nama_lengkap'], 'email' => $data['email']]);
            if (! empty($data['password'])) {
                $terkini->password = $data['password'];
            }
            $terkini->save();
            $terkini->syncRoles([$peranBaru]);

            $this->audit->catat($aktor, 'pengguna.diperbarui', $terkini, $lama, $this->ringkas($terkini), ! empty($data['password']) ? 'Kata sandi diatur ulang' : null);

            return $terkini->refresh();
        });
    }

    public function ubahStatus(User $aktor, User $target, bool $aktif): User
    {
        Gate::forUser($aktor)->authorize('sebagai-utama');

        return DB::transaction(function () use ($aktor, $target, $aktif) {
            $terkini = User::query()->lockForUpdate()->findOrFail($target->id_user);

            if (! $aktif) {
                if ($terkini->id_user === $aktor->id_user) {
                    throw new AturanBisnisException('Anda tidak dapat menonaktifkan akun Anda sendiri.', 'KF-052');
                }
                $this->pastikanMasihAdaUtamaAktif($terkini, 'menonaktifkan akun');
            }

            $lama = $this->ringkas($terkini);
            $terkini->update(['is_aktif' => $aktif, 'menunggu_persetujuan' => false]);

            $this->audit->catat($aktor, $aktif ? 'pengguna.diaktifkan' : 'pengguna.dinonaktifkan', $terkini, $lama, $this->ringkas($terkini));

            return $terkini->refresh();
        });
    }

    /** Pengguna memperbarui profil dan kata sandinya sendiri (halaman "Akun Saya"). */
    public function perbaruiAkunSendiri(User $user, string $namaLengkap, ?string $passwordBaru = null): User
    {
        return DB::transaction(function () use ($user, $namaLengkap, $passwordBaru) {
            $lama = $this->ringkas($user);

            $user->nama_lengkap = $namaLengkap;
            if (! empty($passwordBaru)) {
                $user->password = $passwordBaru;
            }
            $user->save();

            $this->audit->catat($user, 'akun.diperbarui', $user, $lama, $this->ringkas($user), ! empty($passwordBaru) ? 'Kata sandi diganti' : null);

            return $user->refresh();
        });
    }

    public function sandiBenar(User $user, string $sandi): bool
    {
        return Hash::check($sandi, $user->password);
    }

    /**
     * Sistem harus selalu memiliki minimal satu Utama aktif; kalau tidak, tidak ada lagi yang dapat memutuskan RAB.
     */
    private function pastikanMasihAdaUtamaAktif(User $target, string $tindakan): void
    {
        if (! $target->isUtama() || ! $target->is_aktif) {
            return;
        }

        $lainnya = User::role(Peran::Utama->value)
            ->where('is_aktif', true)
            ->where('id_user', '!=', $target->id_user)
            ->lockForUpdate()
            ->count();

        if ($lainnya === 0) {
            throw new AturanBisnisException("Gagal {$tindakan}: sistem harus memiliki minimal satu Utama aktif.", 'KF-052');
        }
    }

    /** @return array<string, mixed> */
    private function ringkas(User $user): array
    {
        return [
            'nama_lengkap' => $user->nama_lengkap,
            'email' => $user->email,
            'peran' => $user->getRoleNames()->first(),
            'is_aktif' => (bool) $user->is_aktif,
            'menunggu_persetujuan' => (bool) $user->menunggu_persetujuan,
        ];
    }
}
