<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Penyesuaian istilah: peran "NOA" menjadi "Cabang" dan "NOC" menjadi "Utama" pada data yang sudah ada.
 * Migrasi ini satu-satunya berkas yang masih menyebut nama lama, karena tugasnya memetakan data lama ke nama baru.
 * Aman dijalankan pada instalasi baru (tidak ada yang diubah bila nama lama tidak ditemukan).
 */
return new class extends Migration
{
    /** @var array<string, string> nama lama => nama baru */
    private const PERAN = ['NOA' => 'Cabang', 'NOC' => 'Utama'];

    /** @var array<string, string> domain email demo lama => baru */
    private const DOMAIN = ['@noa.' => '@cabang.', '@noc.' => '@utama.'];

    public function up(): void
    {
        foreach (self::PERAN as $lama => $baru) {
            // Lewati bila peran baru sudah ada (mis. hasil seeder) agar tidak melanggar unique (name, guard_name).
            if (! DB::table('roles')->where('name', $baru)->exists()) {
                DB::table('roles')->where('name', $lama)->update(['name' => $baru]);
            }
        }

        if (Schema::hasColumn('pengajuan_rab', 'catatan_noc') && ! Schema::hasColumn('pengajuan_rab', 'catatan_utama')) {
            Schema::table('pengajuan_rab', fn (Blueprint $t) => $t->renameColumn('catatan_noc', 'catatan_utama'));
        }

        foreach (self::DOMAIN as $lama => $baru) {
            DB::table('users')->where('email', 'like', "%{$lama}%")
                ->update(['email' => DB::raw("REPLACE(email, '{$lama}', '{$baru}')")]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        foreach (array_flip(self::PERAN) as $baru => $lama) {
            if (! DB::table('roles')->where('name', $lama)->exists()) {
                DB::table('roles')->where('name', $baru)->update(['name' => $lama]);
            }
        }

        if (Schema::hasColumn('pengajuan_rab', 'catatan_utama') && ! Schema::hasColumn('pengajuan_rab', 'catatan_noc')) {
            Schema::table('pengajuan_rab', fn (Blueprint $t) => $t->renameColumn('catatan_utama', 'catatan_noc'));
        }

        foreach (array_flip(self::DOMAIN) as $baru => $lama) {
            DB::table('users')->where('email', 'like', "%{$baru}%")
                ->update(['email' => DB::raw("REPLACE(email, '{$baru}', '{$lama}')")]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
