<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payslips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('gurus')->cascadeOnDelete();
            $table->integer('bulan');
            $table->integer('tahun');
            $table->integer('total_kehadiran')->default(0);
            $table->integer('total_terlambat')->default(0);
            $table->integer('total_jtm')->default(0);
            $table->decimal('total_gaji_bersih', 15, 2)->default(0);
            $table->string('status')->default('DRAFT'); // DRAFT, APPROVED, PAID
            $table->timestamps();

            // Satu guru hanya punya satu slip gaji per bulan
            $table->unique(['guru_id', 'bulan', 'tahun']);
        });

        Schema::create('payslip_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payslip_id')->constrained('payslips')->cascadeOnDelete();
            $table->string('nama_komponen');
            $table->string('jenis'); // PENAMBAHAN, POTONGAN
            $table->decimal('nominal', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payslip_details');
        Schema::dropIfExists('payslips');
    }
};
