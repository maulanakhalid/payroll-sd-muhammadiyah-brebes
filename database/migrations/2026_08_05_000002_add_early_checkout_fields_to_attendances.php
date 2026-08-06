<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->text('keterangan_pulang_awal')->nullable()->after('keterangan_terlambat');
            $table->string('bukti_pulang_awal')->nullable()->after('keterangan_pulang_awal');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['keterangan_pulang_awal', 'bukti_pulang_awal']);
        });
    }
};
