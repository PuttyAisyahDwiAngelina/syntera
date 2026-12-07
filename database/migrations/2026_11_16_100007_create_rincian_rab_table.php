<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Entitas lemah dari pengajuan_rab: composite PK (id_rab, no_rincian). KF-010.
        Schema::create('rincian_rab', function (Blueprint $table) {
            $table->unsignedBigInteger('id_rab');
            $table->unsignedSmallInteger('no_rincian');
            $table->foreignId('id_kategori')->constrained('kategori_anggaran', 'id_kategori')->restrictOnDelete();
            $table->string('uraian', 200);
            $table->decimal('kuantitas', 12, 2)->default(1);
            $table->string('satuan', 30)->default('paket');
            $table->decimal('harga_satuan', 15, 2);
            $table->decimal('subtotal', 17, 2)->storedAs('kuantitas * harga_satuan');
            $table->timestamps();

            $table->primary(['id_rab', 'no_rincian']);
            $table->foreign('id_rab')->references('id_rab')->on('pengajuan_rab')->cascadeOnDelete();
            $table->index('id_kategori');
        });

        DB::statement('ALTER TABLE rincian_rab ADD CONSTRAINT ck_rincian_nilai CHECK (kuantitas > 0 AND harga_satuan >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('rincian_rab');
    }
};
