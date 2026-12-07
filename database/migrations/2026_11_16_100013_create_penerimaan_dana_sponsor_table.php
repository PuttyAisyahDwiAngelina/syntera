<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // KF-040 / AB-10: penerimaan kas sponsor dicatat sebagai LIABILITAS; pengakuan pendapatan dihitung
        // bertahap dari realisasi biaya kegiatan (lihat Kegiatan::pendapatanSponsorTerealisasi()).
        Schema::create('penerimaan_dana_sponsor', function (Blueprint $table) {
            $table->id('id_penerimaan');
            $table->foreignId('id_sponsor')->constrained('sponsor', 'id_sponsor')->restrictOnDelete();
            $table->foreignId('id_kegiatan')->constrained('kegiatan', 'id_kegiatan')->restrictOnDelete();
            $table->foreignId('id_user')->constrained('users', 'id_user')->restrictOnDelete(); // pencatat (Utama)
            $table->date('tgl_terima');
            $table->decimal('jumlah_diterima', 15, 2);
            $table->string('no_bukti_transfer', 60)->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();

            $table->index(['id_kegiatan', 'tgl_terima']);
        });

        DB::statement('ALTER TABLE penerimaan_dana_sponsor ADD CONSTRAINT ck_penerimaan_jumlah CHECK (jumlah_diterima > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('penerimaan_dana_sponsor');
    }
};
