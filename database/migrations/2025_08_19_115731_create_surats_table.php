<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('surats', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_1');
            $table->string('nomor_2');
            $table->string('nomor_3');
            $table->string('nomor_4');
            $table->string('nomor_5');
            $table->string('nama_pihak2');
            $table->string('banjar');
            $table->string('tgl');
            $table->string('waktu');
            $table->string('petugas');
            $table->string('keterangan');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surats');
    }
};
