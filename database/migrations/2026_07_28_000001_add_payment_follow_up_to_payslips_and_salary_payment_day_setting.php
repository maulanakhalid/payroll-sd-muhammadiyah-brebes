<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payslips', function (Blueprint $table) {
            $table->timestamp('payment_followed_up_at')->nullable()->after('payment_note');
        });

        DB::table('settings')->insertOrIgnore([
            [
                'key' => 'salary_payment_day',
                'value' => '25',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'salary_payment_day')->delete();

        Schema::table('payslips', function (Blueprint $table) {
            $table->dropColumn('payment_followed_up_at');
        });
    }
};
