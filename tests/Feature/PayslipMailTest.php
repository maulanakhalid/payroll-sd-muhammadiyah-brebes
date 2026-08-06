<?php

namespace Tests\Feature;

use App\Mail\PayslipApprovedMail;
use App\Mail\PayslipPaidMail;
use App\Mail\PayslipSubmittedMail;
use App\Models\Guru;
use App\Models\Payslip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PayslipMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_submitting_payslip_notifies_kepsek(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $kepsekUser = User::factory()->create(['role' => 'kepsek', 'email' => 'kepsek@example.test']);
        Guru::query()->create([
            'user_id' => $kepsekUser->id,
            'kode_guru' => 'GR-MAIL-KEPSEK',
            'status_pegawai' => 'Tetap',
            'jabatan' => 'Kepala Sekolah',
            'alamat' => 'Brebes',
            'face_descriptor' => array_fill(0, 128, 0.1),
            'face_registered_at' => now(),
        ]);
        [, $guru] = $this->teacher();
        $payslip = $this->payslip($guru, 'DRAFT');
        $payslip->details()->create([
            'nama_komponen' => 'Gaji Pokok',
            'jenis' => 'PENAMBAHAN',
            'nominal' => 2500000,
        ]);
        $payslip->update(['total_gaji_bersih' => 2500000]);

        $this->actingAs($admin)
            ->patch(route('admin.payslips.submit', $payslip))
            ->assertSessionHasNoErrors();

        Mail::assertSent(
            PayslipSubmittedMail::class,
            fn ($mail) => $mail->hasTo('kepsek@example.test') && $mail->payslip->is($payslip),
        );
    }

    public function test_approving_payslip_notifies_teacher(): void
    {
        Mail::fake();

        $kepsekUser = User::factory()->create(['role' => 'kepsek']);
        Guru::query()->create([
            'user_id' => $kepsekUser->id,
            'kode_guru' => 'GR-MAIL-KS2',
            'status_pegawai' => 'Tetap',
            'jabatan' => 'Kepala Sekolah',
            'alamat' => 'Brebes',
            'face_descriptor' => array_fill(0, 128, 0.1),
            'face_registered_at' => now(),
        ]);
        [, $guru] = $this->teacher();
        $payslip = $this->payslip($guru, 'WAITING_APPROVAL');
        $payslip->details()->create([
            'nama_komponen' => 'Gaji Pokok',
            'jenis' => 'PENAMBAHAN',
            'nominal' => 2500000,
        ]);
        $payslip->update(['total_gaji_bersih' => 2500000]);

        $this->actingAs($kepsekUser)
            ->patch(route('kepsek.payslips.approve', $payslip))
            ->assertSessionHasNoErrors();

        Mail::assertSent(
            PayslipApprovedMail::class,
            fn ($mail) => $mail->hasTo('mail-guru@example.test'),
        );
    }

    public function test_payment_notifies_teacher(): void
    {
        Mail::fake();
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin']);
        [, $guru] = $this->teacher();
        $payslip = $this->payslip($guru, 'APPROVED');

        $this->actingAs($admin)
            ->post(route('admin.payslips.payment', $payslip), [
                'payment_proof' => UploadedFile::fake()->image('bukti.png'),
            ])
            ->assertSessionHasNoErrors();

        Mail::assertSent(
            PayslipPaidMail::class,
            fn ($mail) => $mail->hasTo('mail-guru@example.test'),
        );
    }

    private function teacher(): array
    {
        $user = User::factory()->create(['role' => 'guru', 'email' => 'mail-guru@example.test']);
        $guru = Guru::query()->create([
            'user_id' => $user->id,
            'kode_guru' => 'GR-MAIL-0001',
            'status_pegawai' => 'Tetap',
            'jabatan' => 'Pengajar',
            'alamat' => 'Brebes',
            'bank_name' => 'BRI',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Guru Mail',
            'face_descriptor' => array_fill(0, 128, 0.1),
            'face_registered_at' => now(),
        ]);

        return [$user, $guru];
    }

    private function payslip(Guru $guru, string $status): Payslip
    {
        return Payslip::query()->create([
            'guru_id' => $guru->id,
            'bulan' => 5,
            'tahun' => 2026,
            'total_kehadiran' => 20,
            'total_terlambat' => 0,
            'total_jtm' => 24,
            'total_gaji_bersih' => 2500000,
            'status' => $status,
            'submitted_at' => $status === 'WAITING_APPROVAL' ? now() : null,
        ]);
    }
}
