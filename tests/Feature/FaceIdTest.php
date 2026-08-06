<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Guru;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaceIdTest extends TestCase
{
    use RefreshDatabase;

    private const VALID_JPEG_BASE64 = '/9j/4AAQSkZJRgABAQEAYABgAAD//gA+Q1JFQVRPUjogZ2QtanBlZyB2MS4wICh1c2luZyBJSkcgSlBFRyB2ODApLCBkZWZhdWx0IHF1YWxpdHkK/9sAQwAIBgYHBgUIBwcHCQkICgwUDQwLCwwZEhMPFB0aHx4dGhwcICQuJyAiLCMcHCg3KSwwMTQ0NB8nOT04MjwuMzQy/9sAQwEJCQkMCwwYDQ0YMiEcITIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIy/8AAEQgACgAKAwEiAAIRAQMRAf/EAB8AAAEFAQEBAQEBAAAAAAAAAAABAgMEBQYHCAkKC//EALUQAAIBAwMCBAMFBQQEAAABfQECAwAEEQUSITFBBhNRYQcicRQygZGhCCNCscEVUtHwJDNicoIJChYXGBkaJSYnKCkqNDU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6g4SFhoeIiYqSk5SVlpeYmZqio6Slpqeoqaqys7S1tre4ubrCw8TFxsfIycrS09TV1tfY2drh4uPk5ebn6Onq8fLz9PX29/j5+v/EAB8BAAMBAQEBAQEBAQEAAAAAAAABAgMEBQYHCAkKC//EALURAAIBAgQEAwQHBQQEAAECdwABAgMRBAUhMQYSQVEHYXETIjKBCBRCkaGxwQkjM1LwFWJy0QoWJDThJfEXGBkaJicoKSo1Njc4OTpDREVGR0hJSlNUVVZXWFlaY2RlZmdoaWpzdHV2d3h5eoKDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uLj5OXm5+jp6vLz9PX29/j5+v/aAAwDAQACEQMRAD8A4uiiivmT9xP/2Q==';

    public function test_teacher_without_face_id_is_forced_to_enrollment_page(): void
    {
        [$user] = $this->teacher(withFaceId: false);

        $this->actingAs($user)
            ->get(route('guru.dashboard'))
            ->assertRedirect(route('guru.face-id.create'));

        $this->actingAs($user)
            ->get(route('guru.attendance.create'))
            ->assertRedirect(route('guru.face-id.create'));
    }

    public function test_teacher_with_face_id_is_not_redirected(): void
    {
        [$user] = $this->teacher(withFaceId: true);

        $this->actingAs($user)
            ->get(route('guru.dashboard'))
            ->assertOk();
    }

    public function test_enrollment_page_redirects_away_once_face_id_already_registered(): void
    {
        [$user] = $this->teacher(withFaceId: true);

        $this->actingAs($user)
            ->get(route('guru.face-id.create'))
            ->assertRedirect(route('portal'));
    }

    public function test_teacher_can_register_face_id_with_a_valid_descriptor(): void
    {
        [$user, $guru] = $this->teacher(withFaceId: false);
        $descriptor = array_fill(0, 128, 0.1);

        $this->actingAs($user)
            ->post(route('guru.face-id.store'), [
                'descriptor' => json_encode($descriptor),
            ])
            ->assertRedirect(route('portal'));

        $guru->refresh();
        $this->assertTrue($guru->hasFaceId());
        $this->assertEquals($descriptor, $guru->face_descriptor);
        $this->assertNotNull($guru->face_registered_at);
    }

    public function test_face_id_registration_rejects_malformed_descriptor(): void
    {
        [$user, $guru] = $this->teacher(withFaceId: false);

        $this->actingAs($user)
            ->post(route('guru.face-id.store'), [
                'descriptor' => json_encode([1, 2, 3]),
            ])
            ->assertSessionHasErrors('descriptor');

        $this->assertFalse($guru->refresh()->hasFaceId());
    }

    public function test_attendance_is_rejected_when_face_does_not_match_registered_face_id(): void
    {
        [$user] = $this->teacher(withFaceId: true);
        $mismatchedDescriptor = array_fill(0, 128, 5.0);

        $this->actingAs($user)
            ->from(route('guru.attendance.create'))
            ->post(route('guru.attendance.store'), [
                'latitude' => -6.2,
                'longitude' => 106.816666,
                'photo' => 'data:image/jpeg;base64,'.self::VALID_JPEG_BASE64,
                'face_descriptor' => json_encode($mismatchedDescriptor),
            ])
            ->assertRedirect(route('guru.attendance.create'))
            ->assertSessionHasErrors('face_descriptor');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_attendance_succeeds_when_face_matches_registered_face_id(): void
    {
        $this->travelTo(now()->setDate(2026, 7, 29)->setTime(7, 0));
        [$user, $guru] = $this->teacher(withFaceId: true);
        $matchingDescriptor = array_fill(0, 128, 0.1);

        $this->actingAs($user)
            ->post(route('guru.attendance.store'), [
                'latitude' => -6.2,
                'longitude' => 106.816666,
                'photo' => 'data:image/jpeg;base64,'.self::VALID_JPEG_BASE64,
                'face_descriptor' => json_encode($matchingDescriptor),
            ])
            ->assertRedirect(route('guru.attendance.create'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendances', ['guru_id' => $guru->id]);
    }

    public function test_attendance_within_late_tolerance_is_marked_present(): void
    {
        $this->travelTo(now()->setDate(2026, 7, 29)->setTime(7, 20));
        Setting::query()->where('key', 'attendance_start_time')->update(['value' => '07:00:00']);
        Setting::query()->updateOrCreate(['key' => 'attendance_late_tolerance_minutes'], ['value' => '30']);
        [$user, $guru] = $this->teacher(withFaceId: true);

        $this->actingAs($user)
            ->post(route('guru.attendance.store'), [
                'latitude' => -6.2,
                'longitude' => 106.816666,
                'photo' => 'data:image/jpeg;base64,'.self::VALID_JPEG_BASE64,
                'face_descriptor' => json_encode(array_fill(0, 128, 0.1)),
            ])
            ->assertRedirect(route('guru.attendance.create'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendances', [
            'guru_id' => $guru->id,
            'tanggal' => '2026-07-29 00:00:00',
            'jam_masuk' => '07:20:00',
            'status' => 'Hadir',
        ]);
    }

    public function test_attendance_after_late_tolerance_is_still_only_marked_late(): void
    {
        $this->travelTo(now()->setDate(2026, 7, 30)->setTime(7, 31));
        Setting::query()->where('key', 'attendance_start_time')->update(['value' => '07:00:00']);
        Setting::query()->updateOrCreate(['key' => 'attendance_late_tolerance_minutes'], ['value' => '30']);
        [$user, $guru] = $this->teacher(withFaceId: true);

        $this->actingAs($user)
            ->post(route('guru.attendance.store'), [
                'latitude' => -6.2,
                'longitude' => 106.816666,
                'photo' => 'data:image/jpeg;base64,'.self::VALID_JPEG_BASE64,
                'face_descriptor' => json_encode(array_fill(0, 128, 0.1)),
            ])
            ->assertRedirect(route('guru.attendance.create'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendances', [
            'guru_id' => $guru->id,
            'tanggal' => '2026-07-30 00:00:00',
            'jam_masuk' => '07:31:00',
            'status' => 'Terlambat',
        ]);
    }

    public function test_checkout_before_attendance_deadline_succeeds(): void
    {
        $this->travelTo(now()->setDate(2026, 7, 29)->setTime(13, 59));
        Setting::query()->updateOrCreate(['key' => 'attendance_end_time'], ['value' => '14:00:00']);
        [$user, $guru] = $this->teacher(withFaceId: true);

        Attendance::query()->create([
            'guru_id' => $guru->id,
            'tanggal' => '2026-07-29',
            'jam_masuk' => '07:00:00',
            'status' => 'Hadir',
        ]);

        $this->actingAs($user)
            ->from(route('guru.attendance.create'))
            ->post(route('guru.attendance.store'), $this->attendancePayload())
            ->assertRedirect(route('guru.attendance.create'))
            ->assertSessionHasNoErrors();

        $this->assertSame('13:59:00', Attendance::query()->where('guru_id', $guru->id)->firstOrFail()->jam_keluar);
    }

    public function test_attendance_before_opening_time_is_rejected(): void
    {
        $this->travelTo(now()->setDate(2026, 7, 29)->setTime(6, 59));
        Setting::query()->updateOrCreate(['key' => 'attendance_start_time'], ['value' => '07:00:00']);
        [$user] = $this->teacher(withFaceId: true);

        $this->actingAs($user)
            ->from(route('guru.attendance.create'))
            ->post(route('guru.attendance.store'), $this->attendancePayload())
            ->assertRedirect(route('guru.attendance.create'))
            ->assertSessionHasErrors('attendance');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_attendance_after_closing_time_is_rejected(): void
    {
        $this->travelTo(now()->setDate(2026, 7, 29)->setTime(14, 1));
        Setting::query()->updateOrCreate(['key' => 'attendance_end_time'], ['value' => '14:00:00']);
        [$user] = $this->teacher(withFaceId: true);

        $this->actingAs($user)
            ->from(route('guru.attendance.create'))
            ->post(route('guru.attendance.store'), $this->attendancePayload())
            ->assertRedirect(route('guru.attendance.create'))
            ->assertSessionHasErrors('attendance');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_checkout_at_work_end_time_succeeds(): void
    {
        $this->travelTo(now()->setDate(2026, 7, 29)->setTime(14, 0));
        Setting::query()->updateOrCreate(['key' => 'attendance_end_time'], ['value' => '14:00:00']);
        [$user, $guru] = $this->teacher(withFaceId: true);

        Attendance::query()->create([
            'guru_id' => $guru->id,
            'tanggal' => '2026-07-29',
            'jam_masuk' => '07:00:00',
            'status' => 'Hadir',
        ]);

        $this->actingAs($user)
            ->post(route('guru.attendance.store'), $this->attendancePayload())
            ->assertRedirect(route('guru.attendance.create'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendances', [
            'guru_id' => $guru->id,
            'tanggal' => '2026-07-29 00:00:00',
            'jam_keluar' => '14:00:00',
        ]);
    }

    public function test_attendance_on_non_workday_is_rejected(): void
    {
        $this->travelTo(now()->setDate(2026, 8, 2)->setTime(7, 0));
        Setting::query()->updateOrCreate(['key' => 'attendance_work_days'], ['value' => '1,2,3,4,5,6']);
        [$user] = $this->teacher(withFaceId: true);

        $this->actingAs($user)
            ->from(route('guru.attendance.create'))
            ->post(route('guru.attendance.store'), $this->attendancePayload())
            ->assertRedirect(route('guru.attendance.create'))
            ->assertSessionHasErrors('attendance');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_kepsek_without_face_id_is_forced_to_enrollment_page(): void
    {
        [$user] = $this->kepsek(withFaceId: false);

        $this->actingAs($user)
            ->get(route('kepsek.dashboard'))
            ->assertRedirect(route('guru.face-id.create'));

        $this->actingAs($user)
            ->get(route('kepsek.payslips.index'))
            ->assertRedirect(route('guru.face-id.create'));
    }

    public function test_kepsek_can_register_face_id_and_returns_to_own_dashboard(): void
    {
        [$user, $guru] = $this->kepsek(withFaceId: false);

        $this->actingAs($user)
            ->post(route('guru.face-id.store'), [
                'descriptor' => json_encode(array_fill(0, 128, 0.1)),
            ])
            ->assertRedirect(route('portal'));

        $this->assertTrue($guru->refresh()->hasFaceId());

        $this->actingAs($user)
            ->get(route('portal'))
            ->assertRedirect(route('kepsek.dashboard'));
    }

    public function test_kepsek_can_open_attendance_page_and_submit_matching_attendance(): void
    {
        $this->travelTo(now()->setDate(2026, 7, 29)->setTime(7, 0));
        [$user, $guru] = $this->kepsek(withFaceId: true);

        $this->actingAs($user)
            ->get(route('guru.attendance.create'))
            ->assertOk();

        $this->actingAs($user)
            ->post(route('guru.attendance.store'), [
                'latitude' => -6.2,
                'longitude' => 106.816666,
                'photo' => 'data:image/jpeg;base64,'.self::VALID_JPEG_BASE64,
                'face_descriptor' => json_encode(array_fill(0, 128, 0.1)),
            ])
            ->assertRedirect(route('guru.attendance.create'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendances', ['guru_id' => $guru->id]);
    }

    public function test_admin_is_never_asked_for_face_id(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('profile.edit'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('guru.attendance.create'))
            ->assertForbidden();
    }

    private function kepsek(bool $withFaceId): array
    {
        $user = User::factory()->create(['role' => 'kepsek']);

        $guru = Guru::query()->create([
            'user_id' => $user->id,
            'kode_guru' => 'GR-FACE-KS'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
            'status_pegawai' => 'Tetap',
            'jabatan' => 'Kepala Sekolah',
            'alamat' => 'Brebes',
            'face_descriptor' => $withFaceId ? array_fill(0, 128, 0.1) : null,
            'face_registered_at' => $withFaceId ? now() : null,
        ]);

        return [$user, $guru];
    }

    private function teacher(bool $withFaceId): array
    {
        $user = User::factory()->create(['role' => 'guru']);

        $guru = Guru::query()->create([
            'user_id' => $user->id,
            'kode_guru' => 'GR-FACE-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
            'status_pegawai' => 'Tetap',
            'jabatan' => 'Pengajar',
            'alamat' => 'Brebes',
            'face_descriptor' => $withFaceId ? array_fill(0, 128, 0.1) : null,
            'face_registered_at' => $withFaceId ? now() : null,
        ]);

        return [$user, $guru];
    }

    private function attendancePayload(): array
    {
        return [
            'latitude' => -6.2,
            'longitude' => 106.816666,
            'photo' => 'data:image/jpeg;base64,'.self::VALID_JPEG_BASE64,
            'face_descriptor' => json_encode(array_fill(0, 128, 0.1)),
        ];
    }
}
