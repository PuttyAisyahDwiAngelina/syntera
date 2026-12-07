<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sponsor', function (Blueprint $table) {
            $table->id('id_sponsor');
            $table->string('nama_sponsor', 150);
            $table->string('alamat', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('telepon_sponsor', function (Blueprint $table) {
            $table->unsignedBigInteger('id_sponsor');
            $table->string('no_telp', 20);

            $table->primary(['id_sponsor', 'no_telp']);
            $table->foreign('id_sponsor')->references('id_sponsor')->on('sponsor')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telepon_sponsor');
        Schema::dropIfExists('sponsor');
    }
};
