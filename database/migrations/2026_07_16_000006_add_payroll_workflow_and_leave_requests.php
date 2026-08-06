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
            $table->timestamp('submitted_at')->nullable()->after('status');
            $table->foreignId('approved_by')->nullable()->after('submitted_at')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->timestamp('rejected_at')->nullable()->after('approved_at');
            $table->text('rejection_note')->nullable()->after('rejected_at');
            $table->timestamp('paid_at')->nullable()->after('rejection_note');
            $table->string('payment_proof_path')->nullable()->after('paid_at');
            $table->text('payment_note')->nullable()->after('payment_proof_path');
        });

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('gurus')->cascadeOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('jenis');
            $table->text('alasan');
            $table->string('lampiran_path')->nullable();
            $table->string('status')->default('WAITING_APPROVAL');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_note')->nullable();
            $table->timestamps();
        });

        DB::table('settings')->insertOrIgnore([
            ['key' => 'attendance_start_time', 'value' => '07:00:00', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_requests');

        DB::table('settings')->where('key', 'attendance_start_time')->delete();

        Schema::table('payslips', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn([
                'submitted_at',
                'approved_at',
                'rejected_at',
                'rejection_note',
                'paid_at',
                'payment_proof_path',
                'payment_note',
            ]);
        });
    }
};
