<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Relasi N:N reimbursement <-> rincian_rab ("digunakan"). KF-030.
        Schema::create('detail_reimbursement', function (Blueprint $table) {
            $table->unsignedBigInteger('id_reimbursement');
            $table->unsignedBigInteger('id_rab');
            $table->unsignedSmallInteger('no_rincian');
            $table->decimal('jumlah', 15, 2);
            $table->string('keterangan', 255)->nullable();
            $table->string('path_bukti', 255)->nullable(); // lampiran bukti pengeluaran
            $table->timestamps();

            $table->primary(['id_reimbursement', 'id_rab', 'no_rincian']);
            $table->foreign('id_reimbursement')->references('id_reimbursement')->on('reimbursement')->cascadeOnDelete();
            $table->foreign(['id_rab', 'no_rincian'], 'fk_detail_reimb_rincian')
                ->references(['id_rab', 'no_rincian'])->on('rincian_rab')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE detail_reimbursement ADD CONSTRAINT ck_detail_reimb_jumlah CHECK (jumlah > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_reimbursement');
    }
};
