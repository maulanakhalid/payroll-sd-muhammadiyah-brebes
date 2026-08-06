<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('guru')->after('password')->index();
        });

        // Akun yang sudah ada sebelum fitur guru dianggap sebagai administrator.
        DB::table('users')->update(['role' => 'admin']);

        Schema::create('gurus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('kode_guru')->unique();
            $table->string('status_pegawai');
            $table->string('jabatan');
            $table->text('alamat');
            $table->timestamp('invited_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gurus');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role'));
    }
};
