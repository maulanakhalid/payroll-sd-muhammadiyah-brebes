<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gurus', function (Blueprint $table) {
            $table->json('face_descriptor')->nullable()->after('alamat');
            $table->timestamp('face_registered_at')->nullable()->after('face_descriptor');
        });

        DB::table('settings')->insert([
            'key' => 'face_match_threshold',
            'value' => '0.5',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('gurus', function (Blueprint $table) {
            $table->dropColumn(['face_descriptor', 'face_registered_at']);
        });

        DB::table('settings')->where('key', 'face_match_threshold')->delete();
    }
};
