<?php

namespace Tests\Feature;

use App\Mail\GuruInvitationMail;
use App\Models\Guru;
use App\Models\LeaveRequest;
use App\Models\Payslip;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GuruPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_unified_portal_login(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk ke portal')
            ->assertSee('Satu pintu, akses sesuai peran')
            ->assertDontSee('filament', false);
    }

    public function test_expired_teacher_session_returns_to_unified_login(): void
    {
        $this->get(route('guru.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_teacher_can_login_through_portal_and_open_dashboard(): void
    {
        [$user] = $this->teacher();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('portal'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('portal'))
            ->assertRedirect(route('guru.dashboard'));
        $this->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee('Ruang Guru')
            ->assertSee($user->name);
    }

    public function test_teacher_can_logout_through_unified_portal(): void
    {
        [$user] = $this->teacher();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_teacher_invitation_links_to_unified_login(): void
    {
        [, $guru] = $this->teacher();

        $html = (new GuruInvitationMail($guru, 'temporary-password'))->render();

        $this->assertStringContainsString(route('login'), $html);
        $this->assertStringNotContainsString(route('guru.login'), $html);
        $this->assertStringNotContainsString('filament', $html);
        $this->assertStringContainsString('Masuk ke Portal Payroll Sekolah', $html);
    }

    public function test_non_teacher_is_rejected_from_teacher_panel(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('guru.dashboard'))
            ->assertForbidden();
    }

    public function test_teacher_sees_own_payslip_progress_only(): void
    {
        [$firstUser, $firstGuru] = $this->teacher('guru1@example.test', 'GR-001');
        [, $secondGuru] = $this->teacher('guru2@example.test', 'GR-002');

        $ownPayslip = Payslip::create([
            'guru_id' => $firstGuru->id,
            'bulan' => 6,
            'tahun' => 2026,
            'total_gaji_bersih' => 4500000,
            'status' => 'APPROVED',
        ]);
        $ownDraftPayslip = Payslip::create([
            'guru_id' => $firstGuru->id,
            'bulan' => 5,
            'tahun' => 2026,
            'total_gaji_bersih' => 1234567,
            'status' => 'DRAFT',
        ]);
        $ownWaitingPayslip = Payslip::create([
            'guru_id' => $firstGuru->id,
            'bulan' => 4,
            'tahun' => 2026,
            'total_gaji_bersih' => 2345678,
            'status' => 'WAITING_APPROVAL',
            'submitted_at' => now(),
        ]);
        $otherPayslip = Payslip::create([
            'guru_id' => $secondGuru->id,
            'bulan' => 7,
            'tahun' => 2026,
            'total_gaji_bersih' => 9900000,
            'status' => 'PAID',
        ]);

        $this->actingAs($firstUser)
            ->get(route('guru.payslips.index'))
            ->assertOk()
            ->assertSee('4.500.000')
            ->assertSee('1.234.567')
            ->assertSee('2.345.678')
            ->assertSee('Draft')
            ->assertSee('Menunggu persetujuan')
            ->assertDontSee('9.900.000');

        $this->actingAs($firstUser)
            ->get(route('guru.payslips.show', $otherPayslip))
            ->assertNotFound();

        $this->actingAs($firstUser)
            ->get(route('guru.payslips.show', $ownDraftPayslip))
            ->assertOk()
            ->assertSee('Progres penggajian')
            ->assertSee('PDF belum tersedia');

        $this->actingAs($firstUser)
            ->get(route('guru.payslips.show', $ownPayslip))
            ->assertOk();

        $this->actingAs($firstUser)
            ->get(route('guru.payslips.show', $ownWaitingPayslip))
            ->assertOk()
            ->assertSee('Diajukan');
    }

    public function test_teacher_can_submit_leave_for_own_account(): void
    {
        [$user, $guru] = $this->teacher();

        $this->actingAs($user)
            ->post(route('guru.leaves.store'), [
                'jenis' => 'Sakit',
                'tanggal_mulai' => '2026-07-24',
                'tanggal_selesai' => '2026-07-25',
                'alasan' => 'Memerlukan istirahat.',
            ])
            ->assertRedirect(route('guru.leaves.index'));

        $this->assertDatabaseHas(LeaveRequest::class, [
            'guru_id' => $guru->id,
            'jenis' => 'Sakit',
            'status' => 'WAITING_APPROVAL',
        ]);
    }

    public function test_teacher_can_follow_up_due_approved_unpaid_payslip(): void
    {
        Mail::fake();
        $this->travelTo(now()->setDate(2026, 7, 28)->startOfDay());

        User::factory()->create(['role' => 'admin', 'email' => 'admin-followup@example.test']);
        [$user, $guru] = $this->teacher();
        Setting::query()->updateOrCreate(['key' => 'salary_payment_day'], ['value' => '25']);
        $payslip = Payslip::create([
            'guru_id' => $guru->id,
            'bulan' => 7,
            'tahun' => 2026,
            'total_gaji_bersih' => 4500000,
            'status' => 'APPROVED',
            'approved_at' => now()->subDay(),
        ]);

        $this->actingAs($user)
            ->get(route('guru.payslips.show', $payslip))
            ->assertOk()
            ->assertSee('Jadwal gajian')
            ->assertSee('Follow up pembayaran');

        $this->actingAs($user)
            ->post(route('guru.payslips.follow-up', $payslip))
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertNotNull($payslip->refresh()->payment_followed_up_at);

        $this->actingAs($user)
            ->get(route('guru.payslips.show', $payslip))
            ->assertOk()
            ->assertSee('Difollow up pada');
    }

    public function test_teacher_cannot_follow_up_before_salary_payment_day(): void
    {
        $this->travelTo(now()->setDate(2026, 7, 28)->startOfDay());

        [$user, $guru] = $this->teacher();
        Setting::query()->updateOrCreate(['key' => 'salary_payment_day'], ['value' => '31']);
        $payslip = Payslip::create([
            'guru_id' => $guru->id,
            'bulan' => 7,
            'tahun' => 2026,
            'total_gaji_bersih' => 4500000,
            'status' => 'APPROVED',
            'approved_at' => now()->subDay(),
        ]);

        $this->actingAs($user)
            ->get(route('guru.payslips.show', $payslip))
            ->assertOk()
            ->assertSee('Follow up tersedia setelah tanggal gajian')
            ->assertDontSee('Follow up pembayaran');

        $this->actingAs($user)
            ->from(route('guru.payslips.show', $payslip))
            ->post(route('guru.payslips.follow-up', $payslip))
            ->assertRedirect(route('guru.payslips.show', $payslip))
            ->assertSessionHasErrors('payment');

        $this->assertNull($payslip->refresh()->payment_followed_up_at);
    }

    public function test_teacher_sees_payment_proof_link_when_payslip_is_paid(): void
    {
        [$user, $guru] = $this->teacher();
        $payslip = Payslip::create([
            'guru_id' => $guru->id,
            'bulan' => 7,
            'tahun' => 2026,
            'total_gaji_bersih' => 4500000,
            'status' => 'PAID',
            'paid_at' => now(),
            'payment_proof_path' => 'bukti-transfer/proof.png',
        ]);

        $this->actingAs($user)
            ->get(route('guru.payslips.show', $payslip))
            ->assertOk()
            ->assertSee('Lihat bukti transfer');
    }

    private function teacher(
        string $email = 'guru@example.test',
        string $code = 'GR-TEST',
    ): array {
        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => 'guru',
        ]);

        $guru = Guru::create([
            'user_id' => $user->id,
            'kode_guru' => $code,
            'status_pegawai' => 'Tetap',
            'jabatan' => 'Guru Kelas',
            'alamat' => 'Brebes',
            'face_descriptor' => array_fill(0, 128, 0.1),
            'face_registered_at' => now(),
        ]);

        return [$user, $guru];
    }
}
