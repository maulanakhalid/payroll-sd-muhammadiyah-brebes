<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Guru;
use App\Models\LeaveRequest;
use App\Models\SalaryComponent;
use App\Models\Schedule;
use App\Models\Setting;
use App\Models\User;
use App\Services\PayrollService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlpaAutomationTest extends TestCase
{
    use RefreshDatabase;

    private const MONDAY = '2026-07-20';

    public function test_command_marks_alpa_for_scheduled_teacher_without_attendance(): void
    {
        [, $guru] = $this->teacherWithSchedule('Senin');

        $this->artisan('attendance:mark-alpa', ['--date' => self::MONDAY])
            ->assertSuccessful();

        $this->assertDatabaseHas('attendances', [
            'guru_id' => $guru->id,
            'status' => 'Alpa',
        ]);
    }

    public function test_command_uses_approved_leave_type_instead_of_alpa(): void
    {
        [, $guru] = $this->teacherWithSchedule('Senin');
        LeaveRequest::query()->create([
            'guru_id' => $guru->id,
            'tanggal_mulai' => '2026-07-19',
            'tanggal_selesai' => '2026-07-21',
            'jenis' => 'Sakit',
            'alasan' => 'Demam tinggi.',
            'status' => 'APPROVED',
        ]);

        $this->artisan('attendance:mark-alpa', ['--date' => self::MONDAY])
            ->assertSuccessful();

        $this->assertDatabaseHas('attendances', [
            'guru_id' => $guru->id,
            'status' => 'Sakit',
        ]);
        $this->assertDatabaseMissing('attendances', [
            'guru_id' => $guru->id,
            'status' => 'Alpa',
        ]);
    }

    public function test_command_skips_teacher_with_attendance_or_without_schedule(): void
    {
        [, $present] = $this->teacherWithSchedule('Senin', 'present@example.test');
        Attendance::query()->create([
            'guru_id' => $present->id,
            'tanggal' => self::MONDAY,
            'jam_masuk' => '06:55:00',
            'status' => 'Hadir',
        ]);

        $noScheduleUser = User::factory()->create(['role' => 'guru', 'email' => 'idle@example.test']);
        $noSchedule = Guru::query()->create([
            'user_id' => $noScheduleUser->id,
            'kode_guru' => 'GR-ALPA-IDLE',
            'status_pegawai' => 'Tetap',
            'jabatan' => 'Pengajar',
            'alamat' => 'Brebes',
        ]);

        $this->artisan('attendance:mark-alpa', ['--date' => self::MONDAY])
            ->assertSuccessful();

        $this->assertSame(1, Attendance::query()->where('guru_id', $present->id)->count());
        $this->assertDatabaseMissing('attendances', ['guru_id' => $noSchedule->id]);
    }

    public function test_command_marks_teacher_alpa_when_checkout_is_missing(): void
    {
        [, $guru] = $this->teacherWithSchedule('Senin', 'missing-checkout@example.test');
        Attendance::query()->create([
            'guru_id' => $guru->id,
            'tanggal' => self::MONDAY,
            'jam_masuk' => '07:45:00',
            'status' => 'Terlambat',
        ]);

        $this->artisan('attendance:mark-alpa', ['--date' => self::MONDAY])
            ->assertSuccessful();

        $this->assertDatabaseHas('attendances', [
            'guru_id' => $guru->id,
            'status' => 'Alpa',
            'jam_keluar' => null,
        ]);
    }

    public function test_payroll_applies_alpa_penalty_per_day(): void
    {
        [, $guru] = $this->teacherWithSchedule('Senin');
        Setting::query()->where('key', 'alpa_penalty_per_day')->update(['value' => '50000']);
        Setting::query()->where('key', 'late_penalty_per_incident')->update(['value' => '0']);
        SalaryComponent::query()->create([
            'nama_komponen' => 'Gaji Pokok',
            'jenis' => 'TETAP',
            'default_nominal' => 1000000,
        ]);

        foreach (['2026-07-13', '2026-07-20'] as $date) {
            Attendance::query()->create([
                'guru_id' => $guru->id,
                'tanggal' => $date,
                'status' => 'Alpa',
            ]);
        }

        app(PayrollService::class)->generate(7, 2026);

        $payslip = $guru->payslips()->where('bulan', 7)->where('tahun', 2026)->firstOrFail();

        $this->assertDatabaseHas('payslip_details', [
            'payslip_id' => $payslip->id,
            'nama_komponen' => 'Potongan Alpa',
            'jenis' => 'POTONGAN',
            'nominal' => 100000,
        ]);
        $this->assertSame(900000.0, (float) $payslip->total_gaji_bersih);
    }

    private function teacherWithSchedule(string $day, string $email = 'alpa@example.test'): array
    {
        $user = User::factory()->create(['role' => 'guru', 'email' => $email]);
        $guru = Guru::query()->create([
            'user_id' => $user->id,
            'kode_guru' => 'GR-ALPA-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
            'status_pegawai' => 'Tetap',
            'jabatan' => 'Pengajar',
            'alamat' => 'Brebes',
            'face_descriptor' => array_fill(0, 128, 0.1),
            'face_registered_at' => now(),
        ]);
        Schedule::query()->create([
            'guru_id' => $guru->id,
            'hari' => $day,
            'jam_mulai' => '07:00',
            'jam_selesai' => '09:00',
            'mata_pelajaran' => 'Matematika',
            'kelas' => 'VI',
            'jtm' => 2,
        ]);

        return [$user, $guru];
    }
}
