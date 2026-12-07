<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Relasi N:N pengeluaran <-> rincian_rab ("direalisasikan"). KF-020, AB-04.
        Schema::create('realisasi_rab', function (Blueprint $table) {
            $table->unsignedBigInteger('id_pengeluaran');
            $table->unsignedBigInteger('id_rab');
            $table->unsignedSmallInteger('no_rincian');
            $table->decimal('jumlah_realisasi', 15, 2);
            $table->timestamps();

            $table->primary(['id_pengeluaran', 'id_rab', 'no_rincian']);
            $table->foreign('id_pengeluaran')->references('id_pengeluaran')->on('pengeluaran')->cascadeOnDelete();
            $table->foreign(['id_rab', 'no_rincian'], 'fk_realisasi_rincian')
                ->references(['id_rab', 'no_rincian'])->on('rincian_rab')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE realisasi_rab ADD CONSTRAINT ck_realisasi_jumlah CHECK (jumlah_realisasi > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('realisasi_rab');
    }
};
