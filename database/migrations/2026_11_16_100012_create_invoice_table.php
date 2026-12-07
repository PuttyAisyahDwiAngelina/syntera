<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice', function (Blueprint $table) {
            $table->id('id_invoice');
            $table->unsignedBigInteger('id_pengeluaran'); // 1 invoice : 1 pengeluaran
            $table->unsignedBigInteger('id_vendor');      // salinan vendor pengeluaran, dipaksa konsisten via FK komposit
            $table->foreignId('id_user')->constrained('users', 'id_user')->restrictOnDelete(); // pencatat/pengonfirmasi
            $table->string('no_invoice', 60);
            $table->date('tgl_invoice');
            $table->decimal('total_invoice', 15, 2);
            $table->string('status_verifikasi', 20)->default('menunggu'); // App\Enums\InvoiceStatus
            $table->string('alasan_tidak_valid', 255)->nullable();
            $table->string('path_file', 255)->nullable();
            $table->longText('teks_ocr')->nullable();                     // keluaran mentah Tesseract.js
            $table->boolean('dikonfirmasi_pengguna')->default(false);     // AK-04
            $table->timestamp('tgl_dikonfirmasi')->nullable();
            $table->timestamps();

            $table->unique('id_pengeluaran', 'uq_invoice_pengeluaran');
            // AB-05: nomor invoice yang sama dari vendor yang sama hanya sekali (composite unique index).
            $table->unique(['id_vendor', 'no_invoice'], 'uq_invoice_vendor_nomor');
            $table->foreign(['id_pengeluaran', 'id_vendor'], 'fk_invoice_pengeluaran_vendor')
                ->references(['id_pengeluaran', 'id_vendor'])->on('pengeluaran')->restrictOnDelete();
            $table->index('status_verifikasi');
        });

        DB::statement('ALTER TABLE invoice ADD CONSTRAINT ck_invoice_total CHECK (total_invoice > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice');
    }
};
