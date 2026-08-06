<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Guru;
use App\Models\LeaveRequest;
use App\Models\Payslip;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NativePortalHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_is_ordered_by_day_then_start_time(): void
    {
        [$user, $guru] = $this->guruAccount('guru');

        foreach ([['Senin', '10:00'], ['Selasa', '07:00'], ['Senin', '07:00']] as [$day, $time]) {
            Schedule::query()->create([
                'guru_id' => $guru->id,
                'hari' => $day,
                'jam_mulai' => $time,
                'jam_selesai' => '12:00',
                'mata_pelajaran' => $day.' '.$time,
                'kelas' => 'VI',
                'jtm' => 2,
            ]);
        }

        $this->actingAs($user)
            ->get(route('guru.schedules.index'))
            ->assertOk()
            ->assertSeeInOrder(['Senin 07:00', 'Senin 10:00', 'Selasa 07:00']);
    }

    public function test_admin_absence_record_cannot_be_turned_into_checkout_by_guru(): void
    {
        [$user, $guru] = $this->guruAccount('guru');
        $attendance = Attendance::query()->create([
            'guru_id' => $guru->id,
            'tanggal' => today(),
            'status' => 'Alpa',
        ]);

        $this->actingAs($user)
            ->from(route('guru.attendance.create'))
            ->post(route('guru.attendance.store'), [
                'latitude' => -6.2,
                'longitude' => 106.816666,
                'photo' => 'data:image/jpeg;base64,invalid',
                'face_descriptor' => json_encode(array_fill(0, 128, 0.1)),
            ])
            ->assertRedirect(route('guru.attendance.create'))
            ->assertSessionHasErrors('attendance');

        $this->assertNull($attendance->refresh()->jam_keluar);
    }

    public function test_sensitive_payment_proof_requires_login_and_ownership(): void
    {
        Storage::fake('local');
        [$owner, $guru] = $this->guruAccount('guru');
        [$other] = $this->guruAccount('guru');
        $payslip = $this->payslip($guru, 'PAID');
        $payslip->update(['payment_proof_path' => 'bukti-transfer/proof.png']);
        Storage::disk('local')->put('bukti-transfer/proof.png', 'private-proof');

        $this->get(route('files.payslips.payment-proof', $payslip))
            ->assertRedirect(route('login'));
        $this->actingAs($other)
            ->get(route('files.payslips.payment-proof', $payslip))
            ->assertForbidden();
        $this->actingAs($owner)
            ->get(route('files.payslips.payment-proof', $payslip))
            ->assertOk();
    }

    public function test_detail_mutations_recalculate_net_total(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [, $guru] = $this->guruAccount('guru');
        $payslip = $this->payslip($guru, 'DRAFT');

        $this->actingAs($admin)->post(route('admin.payslip-details.store'), [
            'payslip_id' => $payslip->id,
            'nama_komponen' => 'Tunjangan',
            'jenis' => 'PENAMBAHAN',
            'nominal' => 1000000,
        ])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.payslip-details.store'), [
            'payslip_id' => $payslip->id,
            'nama_komponen' => 'Potongan',
            'jenis' => 'POTONGAN',
            'nominal' => 125000,
        ])->assertSessionHasNoErrors();

        $this->assertSame(875000.0, (float) $payslip->refresh()->total_gaji_bersih);
    }

    public function test_final_leave_and_approved_payslip_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [, $guru] = $this->guruAccount('guru');
        $leave = LeaveRequest::query()->create([
            'guru_id' => $guru->id,
            'tanggal_mulai' => today(),
            'tanggal_selesai' => today(),
            'jenis' => 'Izin',
            'alasan' => 'Final',
            'status' => 'APPROVED',
        ]);
        $payslip = $this->payslip($guru, 'APPROVED');

        $this->actingAs($admin)
            ->from(route('admin.leave-requests.index'))
            ->delete(route('admin.leave-requests.destroy', $leave))
            ->assertSessionHasErrors('status');
        $this->actingAs($admin)
            ->from(route('admin.payslips.index'))
            ->delete(route('admin.payslips.destroy', $payslip))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('leave_requests', ['id' => $leave->id]);
        $this->assertDatabaseHas('payslips', ['id' => $payslip->id]);
    }

    private function guruAccount(string $role): array
    {
        $user = User::factory()->create(['role' => $role]);
        $guru = Guru::query()->create([
            'user_id' => $user->id,
            'kode_guru' => 'GR-HARD-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
            'status_pegawai' => 'Tetap',
            'jabatan' => 'Pengajar',
            'alamat' => 'Brebes',
            'face_descriptor' => $role === 'guru' ? array_fill(0, 128, 0.1) : null,
            'face_registered_at' => $role === 'guru' ? now() : null,
        ]);

        return [$user, $guru];
    }

    private function payslip(Guru $guru, string $status): Payslip
    {
        return Payslip::query()->create([
            'guru_id' => $guru->id,
            'bulan' => $guru->id,
            'tahun' => 2026,
            'total_kehadiran' => 0,
            'total_terlambat' => 0,
            'total_jtm' => 0,
            'total_gaji_bersih' => 0,
            'status' => $status,
        ]);
    }
}
