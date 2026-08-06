<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Payslip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayslipPdfExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_download_own_approved_payslip_as_pdf(): void
    {
        [$user, $guru] = $this->teacher();
        $payslip = $this->payslip($guru, 'APPROVED');
        $payslip->details()->create([
            'nama_komponen' => 'Gaji Pokok',
            'jenis' => 'PENAMBAHAN',
            'nominal' => 2500000,
        ]);

        $response = $this->actingAs($user)->get(route('guru.payslips.pdf', $payslip));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_draft_payslip_pdf_is_not_available(): void
    {
        [$user, $guru] = $this->teacher();
        $payslip = $this->payslip($guru, 'DRAFT');

        $this->actingAs($user)
            ->get(route('guru.payslips.pdf', $payslip))
            ->assertNotFound();
    }

    public function test_teacher_cannot_download_other_teachers_payslip_pdf(): void
    {
        [$user] = $this->teacher();
        [, $otherGuru] = $this->teacher('other@example.test', 'GR-PDF-0002');
        $payslip = $this->payslip($otherGuru, 'PAID');

        $this->actingAs($user)
            ->get(route('guru.payslips.pdf', $payslip))
            ->assertNotFound();
    }

    public function test_admin_can_export_attendance_recap_as_csv(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.attendances.export'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
        $this->assertStringContainsString('Kode Guru', $response->streamedContent());
    }

    public function test_admin_can_export_payroll_recap_as_csv(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [, $guru] = $this->teacher();
        $this->payslip($guru, 'PAID');

        $response = $this->actingAs($admin)->get(route('admin.payslips.export'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
        $this->assertStringContainsString('GR-PDF-0001', $response->streamedContent());
    }

    public function test_teacher_cannot_access_admin_exports(): void
    {
        [$user] = $this->teacher();

        $this->actingAs($user)->get(route('admin.attendances.export'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.payslips.export'))->assertForbidden();
    }

    private function teacher(string $email = 'pdf@example.test', string $code = 'GR-PDF-0001'): array
    {
        $user = User::factory()->create(['role' => 'guru', 'email' => $email]);
        $guru = Guru::query()->create([
            'user_id' => $user->id,
            'kode_guru' => $code,
            'status_pegawai' => 'Tetap',
            'jabatan' => 'Pengajar',
            'alamat' => 'Brebes',
            'face_descriptor' => array_fill(0, 128, 0.1),
            'face_registered_at' => now(),
        ]);

        return [$user, $guru];
    }

    private function payslip(Guru $guru, string $status): Payslip
    {
        return Payslip::query()->create([
            'guru_id' => $guru->id,
            'bulan' => 6,
            'tahun' => 2026,
            'total_kehadiran' => 20,
            'total_terlambat' => 1,
            'total_jtm' => 24,
            'total_gaji_bersih' => 2500000,
            'status' => $status,
            'approved_at' => in_array($status, ['APPROVED', 'PAID'], true) ? now() : null,
            'paid_at' => $status === 'PAID' ? now() : null,
        ]);
    }
}
