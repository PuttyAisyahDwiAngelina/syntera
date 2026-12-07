<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// AK-02 / KB-05: jejak audit persetujuan RAB & reimbursement (siapa, kapan, keputusan, nilai lama/baru).
// Append-only: model JejakAudit menolak update/delete.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jejak_audit', function (Blueprint $table) {
            $table->id('id_audit');
            $table->foreignId('id_user')->nullable()->constrained('users', 'id_user')->restrictOnDelete();
            $table->string('aksi', 40);          // mis. rab.disetujui, reimbursement.dicairkan
            $table->string('objek_tipe', 60);
            $table->string('objek_id', 60);
            $table->json('nilai_lama')->nullable();
            $table->json('nilai_baru')->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['objek_tipe', 'objek_id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jejak_audit');
    }
};
