<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained()->cascadeOnDelete();
            $table->date('tanggal');
            $table->time('jam_masuk')->nullable();
            $table->time('jam_keluar')->nullable();
            $table->string('status')->default('Alpa'); // Hadir, Terlambat, Alpa, Izin, Sakit, Cuti
            
            // Kolom lokasi dan validasi
            $table->string('lat_masuk')->nullable();
            $table->string('long_masuk')->nullable();
            $table->string('lat_keluar')->nullable();
            $table->string('long_keluar')->nullable();
            $table->string('foto_masuk')->nullable(); // Path foto selfie saat masuk
            $table->string('foto_keluar')->nullable(); // Path foto selfie saat keluar
            
            $table->text('keterangan_terlambat')->nullable();
            $table->timestamps();

            // Seorang guru hanya bisa memiliki satu record absensi per hari
            $table->unique(['guru_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
