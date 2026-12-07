<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_rab', function (Blueprint $table) {
            $table->id('id_rab');
            $table->foreignId('id_kegiatan')->constrained('kegiatan', 'id_kegiatan')->restrictOnDelete();
            $table->foreignId('id_user')->constrained('users', 'id_user')->restrictOnDelete(); // pengaju (Cabang)
            $table->unsignedSmallInteger('versi')->default(1);
            $table->string('status', 20)->default('draf'); // App\Enums\RabStatus
            $table->text('catatan_utama')->nullable();
            // Pengambil keputusan (Utama): menyetujui / menolak / mengembalikan untuk revisi.
            $table->foreignId('id_penyetuju')->nullable()->constrained('users', 'id_user')->restrictOnDelete();
            $table->timestamp('tgl_diajukan')->nullable();
            $table->timestamp('tgl_keputusan')->nullable();
            $table->timestamps();

            // Kolom turunan: bernilai 1 hanya bila disetujui, NULL selain itu.
            // Unique (id_kegiatan, disetujui_flag) -> maksimal satu RAB disetujui per kegiatan (asumsi 5.3).
            $table->unsignedTinyInteger('disetujui_flag')->nullable()
                ->storedAs("CASE WHEN status = 'disetujui' THEN 1 ELSE NULL END");

            $table->unique(['id_kegiatan', 'versi'], 'uq_rab_kegiatan_versi'); // AB-01: versi baru, bukan menimpa
            $table->unique(['id_kegiatan', 'disetujui_flag'], 'uq_rab_satu_disetujui');
            $table->index('status');
        });

        // AB-03: penyetuju tidak boleh sama dengan pengaju (lapis terakhir; Policy di server tetap utama).
        DB::statement('ALTER TABLE pengajuan_rab ADD CONSTRAINT ck_rab_pemisahan_tugas CHECK (id_penyetuju IS NULL OR id_penyetuju <> id_user)');
        DB::statement('ALTER TABLE pengajuan_rab ADD CONSTRAINT ck_rab_versi CHECK (versi >= 1)');
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_rab');
    }
};
