<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Insert default settings
        DB::table('settings')->insert([
            ['key' => 'school_latitude', 'value' => '-6.200000', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'school_longitude', 'value' => '106.816666', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'attendance_radius_meters', 'value' => '100', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'late_penalty_per_incident', 'value' => '10000', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
