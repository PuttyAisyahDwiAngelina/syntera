<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan pemilik: satu pengguna Utama boleh menyetujui sekaligus mencairkan reimbursement (AB-09 dilonggarkan).
 * Pencairan tetap mensyaratkan persetujuan terlebih dahulu.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE reimbursement DROP CONSTRAINT ck_reimb_pemisahan_tugas');
        DB::statement('ALTER TABLE reimbursement ADD CONSTRAINT ck_reimb_pencairan_perlu_persetujuan CHECK (id_pencair IS NULL OR id_penyetuju IS NOT NULL)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE reimbursement DROP CONSTRAINT ck_reimb_pencairan_perlu_persetujuan');
        DB::statement('ALTER TABLE reimbursement ADD CONSTRAINT ck_reimb_pemisahan_tugas CHECK (id_pencair IS NULL OR (id_penyetuju IS NOT NULL AND id_pencair <> id_penyetuju))');
    }
};
