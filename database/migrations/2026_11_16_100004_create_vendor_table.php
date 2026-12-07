<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor', function (Blueprint $table) {
            $table->id('id_vendor');
            $table->string('nama_vendor', 150);
            $table->string('alamat', 255)->nullable();
            $table->timestamps();
        });

        // Atribut multivalued "no_telp" -> entitas lemah dengan composite PK.
        Schema::create('telepon_vendor', function (Blueprint $table) {
            $table->unsignedBigInteger('id_vendor');
            $table->string('no_telp', 20);

            $table->primary(['id_vendor', 'no_telp']);
            $table->foreign('id_vendor')->references('id_vendor')->on('vendor')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telepon_vendor');
        Schema::dropIfExists('vendor');
    }
};
