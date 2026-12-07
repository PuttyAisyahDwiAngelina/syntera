<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Akun hasil pendaftaran mandiri menunggu persetujuan Utama sebelum dapat masuk.
            $table->boolean('menunggu_persetujuan')->default(false)->after('is_aktif');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('menunggu_persetujuan');
        });
    }
};
