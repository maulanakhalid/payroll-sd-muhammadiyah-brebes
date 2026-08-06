<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->insertOrIgnore([
            [
                'key' => 'attendance_end_time',
                'value' => '14:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'attendance_work_days',
                'value' => '1,2,3,4,5,6',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        DB::table('settings')
            ->whereIn('key', ['attendance_end_time', 'attendance_work_days'])
            ->delete();
    }
};
