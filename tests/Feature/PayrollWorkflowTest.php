<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Guru;
use App\Models\GuruSalaryComponent;
use App\Models\Payslip;
use App\Models\SalaryComponent;
use App\Models\Schedule;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PayrollWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_generates_payroll_and_null_override_falls_back_to_default_nominal(): void
    {
        [$admin] = $this->account('admin');
        [, $guru] = $this->account('guru');

        Schedule::query()->create([
            'guru_id' => $guru->id,
            'hari' => 'Senin',
            'jam_mulai' => '07:00',
            'jam_selesai' => '09:00',
            'mata_pelajaran' => 'Matematika',
            'kelas' => 'VI',
            'jtm' => 3,
        ]);

        foreach ([
            ['tanggal' => '2026-06-01', 'status' => 'Hadir', 'jam_masuk' => '07:00:00', 'jam_keluar' => '14:00:00'],
            ['tanggal' => '2026-06-02', 'status' => 'Hadir', 'jam_masuk' => '07:00:00', 'jam_keluar' => '14:00:00'],
            ['tanggal' => '2026-06-03', 'status' => 'Terlambat', 'jam_masuk' => '07:15:00', 'jam_keluar' => '14:00:00'],
        ] as $attendance) {
            Attendance::query()->create([
                'guru_id' => $guru->id,
                ...$attendance,
            ]);
        }

        $fixedComponent = SalaryComponent::query()->create([
            'nama_komponen' => 'Gaji Pokok',
            'jenis' => 'TETAP',
            'default_nominal' => 3000000,
        ]);
        SalaryComponent::query()->create([
            'nama_komponen' => 'Uang Kehadiran',
            'jenis' => 'PER_HARI',
            'default_nominal' => 100000,
        ]);
        SalaryComponent::query()->create([
            'nama_komponen' => 'Honor JTM',
            'jenis' => 'PER_JTM',
            'default_nominal' => 50000,
        ]);
        SalaryComponent::query()->create([
            'nama_komponen' => 'Potongan Tetap',
            'jenis' => 'POTONGAN',
            'default_nominal' => 100000,
        ]);

        GuruSalaryComponent::query()->create([
            'guru_id' => $guru->id,
            'salary_component_id' => $fixedComponent->id,
            'nominal_override' => null,
        ]);
        Setting::query()->updateOrCreate(
            ['key' => 'late_penalty_per_incident'],
            ['value' => '10000'],
        );

        $this->actingAs($admin)
            ->post(route('admin.payslips.generate'), [
                'bulan' => 6,
                'tahun' => 2026,
            ])
            ->assertRedirect(route('admin.payslips.index', [
                'bulan' => 6,
                'tahun' => 2026,
            ]))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $payslip = Payslip::query()
            ->where('guru_id', $guru->id)
            ->where('bulan', 6)
            ->where('tahun', 2026)
            ->firstOrFail()
            ->load('details');

        $this->assertSame('DRAFT', $payslip->status);
        $this->assertSame(2, $payslip->total_kehadiran);
        $this->assertSame(1, $payslip->total_terlambat);
        $this->assertSame(12, $payslip->total_jtm);
        $this->assertEquals(3690000.0, (float) $payslip->total_gaji_bersih);
        $this->assertCount(5, $payslip->details);

        $fixedDetail = $payslip->details
            ->firstWhere('nama_komponen', 'Gaji Pokok');

        $this->assertNotNull($fixedDetail);
        $this->assertSame('PENAMBAHAN', $fixedDetail->jenis);
        $this->assertEquals(3000000.0, (float) $fixedDetail->nominal);
    }

    public function test_payroll_does_not_count_incomplete_attendance_as_present(): void
    {
        [$admin] = $this->account('admin');
        [, $guru] = $this->account('guru');

        Attendance::query()->create([
            'guru_id' => $guru->id,
            'tanggal' => '2026-06-01',
            'status' => 'Hadir',
            'jam_masuk' => '07:00:00',
            'jam_keluar' => null,
        ]);

        SalaryComponent::query()->create([
            'nama_komponen' => 'Uang Kehadiran',
            'jenis' => 'PER_HARI',
            'default_nominal' => 100000,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.payslips.generate'), [
                'bulan' => 6,
                'tahun' => 2026,
            ])
            ->assertRedirect(route('admin.payslips.index', [
                'bulan' => 6,
                'tahun' => 2026,
            ]))
            ->assertSessionHasNoErrors();

        $payslip = Payslip::query()
            ->where('guru_id', $guru->id)
            ->where('bulan', 6)
            ->where('tahun', 2026)
            ->firstOrFail();

        $this->assertSame(0, $payslip->total_kehadiran);
        $this->assertSame(0, $payslip->total_terlambat);
        $this->assertEquals(0.0, (float) $payslip->total_gaji_bersih);
        $this->assertDatabaseMissing('payslip_details', [
            'payslip_id' => $payslip->id,
            'nama_komponen' => 'Uang Kehadiran',
        ]);
    }

    public function test_honorer_payroll_skips_fixed_salary_and_counts_teaching_hours(): void
    {
        [$admin] = $this->account('admin');
        [, $guru] = $this->account('guru', 'Honorer');

        Schedule::query()->create([
            'guru_id' => $guru->id,
            'hari' => 'Senin',
            'jam_mulai' => '07:00',
            'jam_selesai' => '09:00',
            'mata_pelajaran' => 'Matematika',
            'kelas' => 'VI',
            'jtm' => 3,
        ]);

        SalaryComponent::query()->create([
            'nama_komponen' => 'Gaji Pokok',
            'jenis' => 'TETAP',
            'default_nominal' => 3000000,
        ]);
        SalaryComponent::query()->create([
            'nama_komponen' => 'Honor JTM',
            'jenis' => 'PER_JTM',
            'default_nominal' => 50000,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.payslips.generate'), [
                'bulan' => 6,
                'tahun' => 2026,
            ])
            ->assertRedirect(route('admin.payslips.index', [
                'bulan' => 6,
                'tahun' => 2026,
            ]))
            ->assertSessionHasNoErrors();

        $payslip = Payslip::query()
            ->where('guru_id', $guru->id)
            ->where('bulan', 6)
            ->where('tahun', 2026)
            ->firstOrFail()
            ->load('details');

        $this->assertSame(12, $payslip->total_jtm);
        $this->assertEquals(600000.0, (float) $payslip->total_gaji_bersih);
        $this->assertNull($payslip->details->firstWhere('nama_komponen', 'Gaji Pokok'));
        $this->assertNotNull($payslip->details->firstWhere('nama_komponen', 'Honor JTM'));
    }

    public function test_admin_submits_a_draft_payslip_for_approval(): void
    {
        [$admin] = $this->account('admin');
        [, $guru] = $this->account('guru');
        $payslip = $this->payslip($guru, 'DRAFT', 1);

        $this->actingAs($admin)
            ->from(route('admin.payslips.index'))
            ->patch(route('admin.payslips.submit', $payslip))
            ->assertRedirect(route('admin.payslips.index'))
            ->assertSessionHasNoErrors();

        $payslip->refresh();

        $this->assertSame('WAITING_APPROVAL', $payslip->status);
        $this->assertNotNull($payslip->submitted_at);
        $this->assertNull($payslip->approved_by);
        $this->assertNull($payslip->approved_at);
        $this->assertNull($payslip->rejected_at);
        $this->assertNull($payslip->rejection_note);
    }

    public function test_kepsek_approves_waiting_payslip_with_actor_and_timestamp(): void
    {
        [$kepsek] = $this->account('kepsek');
        [, $guru] = $this->account('guru');
        $payslip = $this->payslip($guru, 'WAITING_APPROVAL', 2);

        $this->actingAs($kepsek)
            ->patch(route('kepsek.payslips.approve', $payslip))
            ->assertRedirect(route('kepsek.payslips.show', $payslip))
            ->assertSessionHasNoErrors();

        $payslip->refresh();

        $this->assertSame('APPROVED', $payslip->status);
        $this->assertSame($kepsek->id, $payslip->approved_by);
        $this->assertNotNull($payslip->approved_at);
        $this->assertNull($payslip->rejected_at);
        $this->assertNull($payslip->rejection_note);
    }

    public function test_kepsek_rejects_waiting_payslip_with_actor_note_and_timestamp(): void
    {
        [$kepsek] = $this->account('kepsek');
        [, $guru] = $this->account('guru');
        $payslip = $this->payslip($guru, 'WAITING_APPROVAL', 3);

        $this->actingAs($kepsek)
            ->patch(route('kepsek.payslips.reject', $payslip), [
                'rejection_note' => 'Jumlah JTM perlu diperiksa kembali.',
            ])
            ->assertRedirect(route('kepsek.payslips.show', $payslip))
            ->assertSessionHasNoErrors();

        $payslip->refresh();

        $this->assertSame('REJECTED', $payslip->status);
        $this->assertSame($kepsek->id, $payslip->approved_by);
        $this->assertNull($payslip->approved_at);
        $this->assertNotNull($payslip->rejected_at);
        $this->assertSame(
            'Jumlah JTM perlu diperiksa kembali.',
            $payslip->rejection_note,
        );
    }

    public function test_admin_uploads_payment_proof_and_marks_approved_payslip_as_paid(): void
    {
        Storage::fake('local');

        [$admin] = $this->account('admin');
        [, $guru] = $this->account('guru');
        $payslip = $this->payslip($guru, 'APPROVED', 4);
        $guru->update([
            'bank_name' => 'BRI',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Guru Payroll',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.payslips.index'))
            ->post(route('admin.payslips.payment', $payslip), [
                'payment_proof' => UploadedFile::fake()->image('transfer.png'),
                'payment_note' => 'Transfer melalui rekening sekolah.',
            ])
            ->assertRedirect(route('admin.payslips.index'))
            ->assertSessionHasNoErrors();

        $payslip->refresh();

        $this->assertSame('PAID', $payslip->status);
        $this->assertNotNull($payslip->paid_at);
        $this->assertNotNull($payslip->payment_proof_path);
        $this->assertSame(
            'Transfer melalui rekening sekolah.',
            $payslip->payment_note,
        );
        Storage::disk('local')->assertExists($payslip->payment_proof_path);
    }

    public function test_submit_rejects_payslip_that_is_not_draft_or_rejected(): void
    {
        [$admin] = $this->account('admin');
        [, $guru] = $this->account('guru');
        $payslip = $this->payslip($guru, 'APPROVED', 5);

        $this->actingAs($admin)
            ->from(route('admin.payslips.index'))
            ->patch(route('admin.payslips.submit', $payslip))
            ->assertRedirect(route('admin.payslips.index'))
            ->assertSessionHasErrors('status');

        $this->assertSame('APPROVED', $payslip->refresh()->status);
    }

    public function test_kepsek_cannot_process_payslip_that_is_not_waiting(): void
    {
        [$kepsek] = $this->account('kepsek');
        [, $guru] = $this->account('guru');
        $payslip = $this->payslip($guru, 'DRAFT', 6);

        $this->actingAs($kepsek)
            ->from(route('kepsek.payslips.show', $payslip))
            ->patch(route('kepsek.payslips.approve', $payslip))
            ->assertRedirect(route('kepsek.payslips.show', $payslip))
            ->assertSessionHasErrors('status');

        $this->assertSame('DRAFT', $payslip->refresh()->status);
        $this->assertNull($payslip->approved_by);
        $this->assertNull($payslip->approved_at);
    }

    public function test_kepsek_cannot_process_own_payslip(): void
    {
        [$kepsek, $guru] = $this->account('kepsek');
        $payslip = $this->payslip($guru, 'WAITING_APPROVAL', 9);

        $this->actingAs($kepsek)
            ->from(route('kepsek.payslips.show', $payslip))
            ->patch(route('kepsek.payslips.approve', $payslip))
            ->assertRedirect(route('kepsek.payslips.show', $payslip))
            ->assertSessionHasErrors('status');

        $this->assertSame('WAITING_APPROVAL', $payslip->refresh()->status);
        $this->assertNull($payslip->approved_by);
        $this->assertNull($payslip->approved_at);
    }

    public function test_admin_can_approve_kepsek_payslip_but_not_regular_teacher_payslip(): void
    {
        [$admin] = $this->account('admin');
        [, $kepsekGuru] = $this->account('kepsek');
        [, $teacherGuru] = $this->account('guru');
        $kepsekPayslip = $this->payslip($kepsekGuru, 'WAITING_APPROVAL', 9);
        $teacherPayslip = $this->payslip($teacherGuru, 'WAITING_APPROVAL', 9);

        $this->actingAs($admin)
            ->patch(route('admin.payslips.approve', $kepsekPayslip))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('APPROVED', $kepsekPayslip->refresh()->status);
        $this->assertSame($admin->id, $kepsekPayslip->approved_by);

        $this->actingAs($admin)
            ->from(route('admin.payslips.index'))
            ->patch(route('admin.payslips.approve', $teacherPayslip))
            ->assertRedirect(route('admin.payslips.index'))
            ->assertSessionHasErrors('status');

        $this->assertSame('WAITING_APPROVAL', $teacherPayslip->refresh()->status);
    }

    public function test_payment_rejects_non_approved_payslip_and_removes_uploaded_file(): void
    {
        Storage::fake('local');

        [$admin] = $this->account('admin');
        [, $guru] = $this->account('guru');
        $payslip = $this->payslip($guru, 'WAITING_APPROVAL', 7);

        $this->actingAs($admin)
            ->from(route('admin.payslips.index'))
            ->post(route('admin.payslips.payment', $payslip), [
                'payment_proof' => UploadedFile::fake()->image('invalid-transition.png'),
            ])
            ->assertRedirect(route('admin.payslips.index'))
            ->assertSessionHasErrors('status');

        $payslip->refresh();

        $this->assertSame('WAITING_APPROVAL', $payslip->status);
        $this->assertNull($payslip->paid_at);
        $this->assertNull($payslip->payment_proof_path);
        $this->assertSame([], Storage::disk('local')->allFiles('bukti-transfer'));
    }

    public function test_payment_requires_complete_bank_account(): void
    {
        Storage::fake('local');

        [$admin] = $this->account('admin');
        [, $guru] = $this->account('guru');
        $payslip = $this->payslip($guru, 'APPROVED', 9);

        $this->actingAs($admin)
            ->from(route('admin.payslips.index'))
            ->post(route('admin.payslips.payment', $payslip), [
                'payment_proof' => UploadedFile::fake()->image('transfer.png'),
            ])
            ->assertRedirect(route('admin.payslips.index'))
            ->assertSessionHasErrors('bank_account');

        $this->assertSame('APPROVED', $payslip->refresh()->status);
        $this->assertNull($payslip->paid_at);
        $this->assertSame([], Storage::disk('local')->allFiles('bukti-transfer'));

        $guru->update([
            'bank_name' => 'BRI',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Guru Payroll',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.payslips.payment', $payslip), [
                'payment_proof' => UploadedFile::fake()->image('transfer-ok.png'),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('PAID', $payslip->refresh()->status);
        Storage::disk('local')->assertExists($payslip->payment_proof_path);
    }

    public function test_payroll_workflow_routes_reject_cross_role_access(): void
    {
        [$admin] = $this->account('admin');
        [$kepsek] = $this->account('kepsek');
        [$guruUser, $guru] = $this->account('guru');
        $payslip = $this->payslip($guru, 'WAITING_APPROVAL', 8);

        $this->actingAs($guruUser)
            ->post(route('admin.payslips.generate'), [
                'bulan' => 8,
                'tahun' => 2026,
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('kepsek.payslips.approve', $payslip))
            ->assertForbidden();

        $this->actingAs($kepsek)
            ->patch(route('admin.payslips.submit', $payslip))
            ->assertForbidden();
    }

    private function account(string $role, string $statusPegawai = 'Tetap'): array
    {
        $user = User::factory()->create([
            'name' => match ($role) {
                'admin' => 'Admin Payroll',
                'kepsek' => 'Kepala Sekolah Payroll',
                default => 'Guru Payroll',
            },
            'email' => fake()->unique()->safeEmail(),
            'role' => $role,
        ]);

        if ($role === 'admin') {
            return [$user, null];
        }

        $guru = Guru::query()->create([
            'user_id' => $user->id,
            'kode_guru' => 'GR-PAY-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
            'status_pegawai' => $statusPegawai,
            'jabatan' => $role === 'kepsek' ? 'Kepala Sekolah' : 'Pengajar',
            'alamat' => 'Brebes',
            'face_descriptor' => array_fill(0, 128, 0.1),
            'face_registered_at' => now(),
        ]);

        return [$user, $guru];
    }

    private function payslip(Guru $guru, string $status, int $month): Payslip
    {
        $payslip = Payslip::query()->create([
            'guru_id' => $guru->id,
            'bulan' => $month,
            'tahun' => 2026,
            'total_kehadiran' => 20,
            'total_terlambat' => 1,
            'total_jtm' => 48,
            'total_gaji_bersih' => 4500000,
            'status' => $status,
            'submitted_at' => $status === 'DRAFT' ? null : now()->subDay(),
            'approved_at' => $status === 'APPROVED' ? now()->subHour() : null,
        ]);

        $payslip->details()->create([
            'nama_komponen' => 'Gaji Bersih Pengujian',
            'jenis' => 'PENAMBAHAN',
            'nominal' => 4500000,
        ]);

        return $payslip;
    }
}
