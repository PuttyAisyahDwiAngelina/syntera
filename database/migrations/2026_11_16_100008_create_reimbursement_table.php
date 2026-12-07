<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reimbursement', function (Blueprint $table) {
            $table->id('id_reimbursement');
            $table->foreignId('id_kegiatan')->constrained('kegiatan', 'id_kegiatan')->restrictOnDelete();
            $table->foreignId('id_user')->constrained('users', 'id_user')->restrictOnDelete(); // pengaju (Cabang)
            $table->decimal('total_diajukan', 15, 2);
            $table->string('status', 20)->default('diajukan'); // App\Enums\ReimbursementStatus
            $table->text('alasan_penolakan')->nullable();

            // Data rekening penerima penggantian (PRD bab 11).
            $table->string('nama_bank', 60);
            $table->text('no_rekening'); // terenkripsi (cast 'encrypted' pada model) -> ciphertext panjang
            $table->string('atas_nama', 120);

            $table->foreignId('id_penyetuju')->nullable()->constrained('users', 'id_user')->restrictOnDelete();
            $table->timestamp('tgl_diajukan')->useCurrent();
            $table->timestamp('tgl_keputusan')->nullable();
            $table->foreignId('id_pencair')->nullable()->constrained('users', 'id_user')->restrictOnDelete();
            $table->timestamp('tgl_dicairkan')->nullable();
            $table->string('no_bukti_pencairan', 60)->nullable();
            $table->timestamps();

            // AB-08: bernilai 1 selama pengajuan aktif (diajukan/disetujui), NULL bila final.
            // Unique (id_kegiatan, aktif_flag) -> hanya satu pengajuan aktif per kegiatan.
            $table->unsignedTinyInteger('aktif_flag')->nullable()
                ->storedAs("CASE WHEN status IN ('diajukan','disetujui') THEN 1 ELSE NULL END");

            $table->unique(['id_kegiatan', 'aktif_flag'], 'uq_reimb_satu_aktif');
            $table->index('status');
        });

        // AB-09: pencair harus orang lain dari penyetuju, dan pencairan wajib didahului persetujuan.
        DB::statement('ALTER TABLE reimbursement ADD CONSTRAINT ck_reimb_pemisahan_tugas CHECK (id_pencair IS NULL OR (id_penyetuju IS NOT NULL AND id_pencair <> id_penyetuju))');
        DB::statement('ALTER TABLE reimbursement ADD CONSTRAINT ck_reimb_total CHECK (total_diajukan > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('reimbursement');
    }
};
