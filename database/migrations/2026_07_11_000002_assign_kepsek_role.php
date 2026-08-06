<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->whereIn('id', DB::table('gurus')->where('jabatan', 'Kepala Sekolah')->select('user_id'))
            ->update(['role' => 'kepsek']);
    }

    public function down(): void
    {
        DB::table('users')
            ->whereIn('id', DB::table('gurus')->where('jabatan', 'Kepala Sekolah')->select('user_id'))
            ->update(['role' => 'guru']);
    }
};
