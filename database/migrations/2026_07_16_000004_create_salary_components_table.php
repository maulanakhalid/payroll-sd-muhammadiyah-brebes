<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salary_components', function (Blueprint $table) {
            $table->id();
            $table->string('nama_komponen');
            $table->string('jenis'); // TETAP, POTONGAN, PER_HARI, PER_JTM
            $table->decimal('default_nominal', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('guru_salary_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('gurus')->cascadeOnDelete();
            $table->foreignId('salary_component_id')->constrained('salary_components')->cascadeOnDelete();
            $table->decimal('nominal_override', 15, 2)->nullable();
            $table->timestamps();
            
            $table->unique(['guru_id', 'salary_component_id'], 'guru_salary_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guru_salary_components');
        Schema::dropIfExists('salary_components');
    }
};
