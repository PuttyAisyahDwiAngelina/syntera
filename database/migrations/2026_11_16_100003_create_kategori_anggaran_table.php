<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_anggaran', function (Blueprint $table) {
            $table->id('id_kategori');
            $table->foreignId('id_akun')->constrained('akun', 'id_akun')->restrictOnDelete();
            $table->string('kode_kategori', 20)->unique(); // AB-11
            $table->string('nama_kategori', 120);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_anggaran');
    }
};
