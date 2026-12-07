<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menyesuaikan istilah pada DATA CONTOH bawaan seeder ("NOC" -> "Utama", "NOA" -> "Cabang").
 * Teks mentah OCR invoice (invoice.teks_ocr) sengaja tidak diubah karena merupakan salinan isi dokumen asli.
 * Idempotent: tidak mengubah apa pun bila nama lama sudah tidak ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('akun')->where('nama_akun', 'Kas NOC')->update(['nama_akun' => 'Kas Utama']);

        DB::table('kegiatan')->where('deskripsi', 'like', '%NOA%')
            ->update(['deskripsi' => DB::raw("REPLACE(deskripsi, 'NOA', 'Cabang')")]);

        DB::table('reimbursement')->where('no_bukti_pencairan', 'like', 'TRF-NOC-%')
            ->update(['no_bukti_pencairan' => DB::raw("REPLACE(no_bukti_pencairan, 'TRF-NOC-', 'TRF-Utama-')")]);
    }

    public function down(): void
    {
        DB::table('akun')->where('nama_akun', 'Kas Utama')->update(['nama_akun' => 'Kas NOC']);

        DB::table('kegiatan')->where('deskripsi', 'like', '%binaan Cabang%')
            ->update(['deskripsi' => DB::raw("REPLACE(deskripsi, 'Cabang', 'NOA')")]);

        DB::table('reimbursement')->where('no_bukti_pencairan', 'like', 'TRF-Utama-%')
            ->update(['no_bukti_pencairan' => DB::raw("REPLACE(no_bukti_pencairan, 'TRF-Utama-', 'TRF-NOC-')")]);
    }
};
