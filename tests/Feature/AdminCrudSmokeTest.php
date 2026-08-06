<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\LeaveRequest;
use App\Models\SalaryComponent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCrudSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_salary_component(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin-crud@example.test',
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.salary-components.store'), [
                'nama_komponen' => 'Tunjangan Transport',
                'jenis' => 'TETAP',
                'default_nominal' => 250000,
            ])
            ->assertRedirect(route('admin.salary-components.index'))
            ->assertSessionHasNoErrors();

        $component = SalaryComponent::query()
            ->where('nama_komponen', 'Tunjangan Transport')
            ->firstOrFail();

        $this->assertDatabaseHas('salary_components', [
            'id' => $component->id,
            'jenis' => 'TETAP',
            'default_nominal' => 250000,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.salary-components.update', $component), [
                'nama_komponen' => 'Honor Transport',
                'jenis' => 'PER_HARI',
                'default_nominal' => 30000,
            ])
            ->assertRedirect(route('admin.salary-components.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('salary_components', [
            'id' => $component->id,
            'nama_komponen' => 'Honor Transport',
            'jenis' => 'PER_HARI',
            'default_nominal' => 30000,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.salary-components.destroy', $component))
            ->assertRedirect(route('admin.salary-components.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('salary_components', [
            'id' => $component->id,
        ]);
    }

    public function test_admin_can_approve_waiting_leave_request_with_actor_and_timestamp(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin-leave@example.test',
            'role' => 'admin',
        ]);
        $teacher = User::factory()->create([
            'email' => 'guru-leave@example.test',
            'role' => 'guru',
        ]);
        $guru = Guru::query()->create([
            'user_id' => $teacher->id,
            'kode_guru' => 'GR-LEAVE-0001',
            'status_pegawai' => 'Tetap',
            'jabatan' => 'Pengajar',
            'alamat' => 'Brebes',
        ]);
        $leaveRequest = LeaveRequest::query()->create([
            'guru_id' => $guru->id,
            'tanggal_mulai' => '2026-08-03',
            'tanggal_selesai' => '2026-08-04',
            'jenis' => 'Sakit',
            'alasan' => 'Memerlukan istirahat.',
            'status' => 'WAITING_APPROVAL',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.leave-requests.index'))
            ->patch(route('admin.leave-requests.approve', $leaveRequest))
            ->assertRedirect(route('admin.leave-requests.index'))
            ->assertSessionHasNoErrors();

        $leaveRequest->refresh();

        $this->assertSame('APPROVED', $leaveRequest->status);
        $this->assertSame($admin->id, $leaveRequest->approved_by);
        $this->assertNotNull($leaveRequest->approved_at);
        $this->assertNull($leaveRequest->rejected_at);
        $this->assertNull($leaveRequest->rejection_note);
    }

    public function test_teacher_updates_own_bank_account_while_admin_has_read_only_list(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin-bank@example.test',
            'role' => 'admin',
        ]);
        $teacher = User::factory()->create([
            'email' => 'guru-bank@example.test',
            'role' => 'guru',
        ]);
        $guru = Guru::query()->create([
            'user_id' => $teacher->id,
            'kode_guru' => 'GR-BANK-0001',
            'status_pegawai' => 'Honorer',
            'jabatan' => 'Pengajar',
            'alamat' => 'Brebes',
            'face_descriptor' => array_fill(0, 128, 0.1),
            'face_registered_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.bank-accounts.index'))
            ->assertOk()
            ->assertSee('GR-BANK-0001');

        $this->actingAs($teacher)
            ->patch(route('profile.update'), [
                'name' => $teacher->name,
                'email' => $teacher->email,
                'bank_name' => 'BRI',
                'bank_account_number' => '1234567890',
                'bank_account_name' => 'Guru Bank',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('gurus', [
            'id' => $guru->id,
            'bank_name' => 'BRI',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Guru Bank',
        ]);
    }
}
