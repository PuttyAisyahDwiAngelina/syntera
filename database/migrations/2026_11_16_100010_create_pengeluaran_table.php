<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengeluaran', function (Blueprint $table) {
            $table->id('id_pengeluaran');
            $table->foreignId('id_kegiatan')->constrained('kegiatan', 'id_kegiatan')->restrictOnDelete();
            $table->foreignId('id_vendor')->constrained('vendor', 'id_vendor')->restrictOnDelete();
            $table->foreignId('id_user')->constrained('users', 'id_user')->restrictOnDelete(); // pencatat
            $table->date('tgl_bayar');
            $table->decimal('total_pengeluaran', 15, 2);
            $table->string('deskripsi', 255);
            $table->boolean('invoice_diterima')->default(false); // KF-021
            $table->date('tgl_invoice_diterima')->nullable();
            $table->timestamps();

            // Target FK komposit dari invoice: menjamin vendor invoice = vendor pengeluaran (AB-05).
            $table->unique(['id_pengeluaran', 'id_vendor'], 'uq_pengeluaran_vendor');
            $table->index(['id_kegiatan', 'tgl_bayar']);
        });

        DB::statement('ALTER TABLE pengeluaran ADD CONSTRAINT ck_pengeluaran_total CHECK (total_pengeluaran > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('pengeluaran');
    }
};
