<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kegiatan', function (Blueprint $table) {
            $table->id('id_kegiatan');
            $table->string('nama_kegiatan', 150);
            $table->text('deskripsi')->nullable();
            $table->unsignedSmallInteger('tahun')->index();
            $table->date('tgl_mulai');
            $table->date('tgl_selesai');
            $table->string('status', 20)->default('direncanakan'); // App\Enums\KegiatanStatus
            $table->timestamps();

            $table->index(['tgl_mulai', 'tgl_selesai']);
        });

        DB::statement('ALTER TABLE kegiatan ADD CONSTRAINT ck_kegiatan_tanggal CHECK (tgl_selesai >= tgl_mulai)');
    }

    public function down(): void
    {
        Schema::dropIfExists('kegiatan');
    }
};
