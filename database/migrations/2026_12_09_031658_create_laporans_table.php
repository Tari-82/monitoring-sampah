<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporans', function (Blueprint $table) {
            $table->id();

            // Relasi ke pelapor (pakai NIK, konsisten dengan sistem login)
            $table->string('nik_pelapor', 16);

            // Data laporan
            $table->string('foto');       // nama file gambar
            $table->string('koordinat');  // lat, long dalam satu string

            // Kriteria SPK (integer 1-5)
            $table->integer('c1'); // Volume
            $table->integer('c2'); // Kebauan
            $table->integer('c3'); // Jenis
            $table->integer('c4'); // Lokasi
            $table->integer('c5'); // Lama Tumpukan

            $table->enum('status', ['pending', 'proses', 'selesai'])->default('pending');
            $table->timestamps();

            $table->foreign('nik_pelapor')->references('nik')->on('masyarakats')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporans');
    }
};
