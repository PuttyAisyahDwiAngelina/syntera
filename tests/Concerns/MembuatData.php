<?php

namespace Tests\Concerns;

use App\Enums\KegiatanStatus;
use App\Enums\Peran;
use App\Enums\TipeAkun;
use App\Models\Akun;
use App\Models\KategoriAnggaran;
use App\Models\Kegiatan;
use App\Models\PengajuanRab;
use App\Models\User;
use App\Models\Vendor;
use App\Services\RabService;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Pembantu pembuatan data uji (tanpa factory). */
trait MembuatData
{
    protected function pengguna(Peran ...$peran): User
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Peran::cases() as $p) {
            Role::findOrCreate($p->value, 'web');
        }

        $user = User::create([
            'nama_lengkap' => 'Uji '.Str::random(6),
            'email' => Str::lower(Str::random(10)).'@uji.test',
            'password' => 'kata-sandi-uji-123',
            'is_aktif' => true,
        ]);
        $user->assignRole(array_map(fn (Peran $p) => $p->value, $peran));

        return $user;
    }

    protected function kegiatan(array $override = []): Kegiatan
    {
        return Kegiatan::create(array_merge([
            'nama_kegiatan' => 'Seminar Gizi Atlet',
            'tahun' => 2026,
            'tgl_mulai' => '2026-11-09',
            'tgl_selesai' => '2026-11-20',
            'status' => KegiatanStatus::Berjalan,
        ], $override));
    }

    protected function kategori(string $kode = 'KON', string $nama = 'Konsumsi'): KategoriAnggaran
    {
        $akun = Akun::firstOrCreate(
            ['kode_akun' => '5-'.$kode],
            ['nama_akun' => 'Beban '.$nama, 'tipe' => TipeAkun::Beban]
        );

        return KategoriAnggaran::firstOrCreate(
            ['kode_kategori' => $kode],
            ['id_akun' => $akun->id_akun, 'nama_kategori' => $nama]
        );
    }

    protected function vendor(string $nama = 'CV Cetak Jaya'): Vendor
    {
        return Vendor::create(['nama_vendor' => $nama]);
    }

    /** @return array{id_kategori:int,uraian:string,kuantitas:int|float,satuan:string,harga_satuan:int|float} */
    protected function baris(KategoriAnggaran $kategori, string $uraian, float|int $kuantitas, float|int $harga, string $satuan = 'paket'): array
    {
        return [
            'id_kategori' => $kategori->id_kategori,
            'uraian' => $uraian,
            'kuantitas' => $kuantitas,
            'satuan' => $satuan,
            'harga_satuan' => $harga,
        ];
    }

    /** Menyusun, mengajukan, dan menyetujui RAB lewat service (alur penuh). */
    protected function rabDisetujui(Kegiatan $kegiatan, User $cabang, User $utama, array $rincian): PengajuanRab
    {
        $service = app(RabService::class);
        $rab = $service->buat($cabang, $kegiatan->id_kegiatan, $rincian);
        $service->ajukan($cabang, $rab);

        return $service->putuskan($utama, $rab, 'setujui');
    }
}
