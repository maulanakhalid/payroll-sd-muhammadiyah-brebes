<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->insertOrIgnore([
            [
                'key'        => 'work_start_time',
                'value'      => '07:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key'        => 'work_end_time',
                'value'      => '15:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        DB::table('settings')
            ->whereIn('key', ['work_start_time', 'work_end_time'])
            ->delete();
    }
};
