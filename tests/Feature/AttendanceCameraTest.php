<?php

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Models\Attendance;
use App\Models\AttendanceLocation;
use App\Models\Intern;
use App\Models\Placement;
use App\Models\User;
use App\Services\AttendancePhotoService;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CameraJpeg;
use Tests\TestCase;

class AttendanceCameraTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-12-03 08:00:00', 'Asia/Jakarta'));
    }

    public function test_token_is_required_one_time_and_bound_to_user_placement_date_and_type(): void
    {
        [$user, $placement] = $this->participant();
        $this->actingAs($user);
        $this->punch('in', ['photo' => CameraJpeg::upload()])->assertJsonValidationErrors('capture_token')
            ->assertJsonPath('errors.capture_token.0', 'Ambil foto ulang');
        $token = $this->token();
        $this->travel(5)->minutes();
        $this->punch('in', ['capture_token' => $token, 'photo' => CameraJpeg::upload()])
            ->assertJsonValidationErrors('capture_token');

        $token = $this->token();
        $this->punch('out', ['capture_token' => $token, 'photo' => CameraJpeg::upload()])
            ->assertJsonValidationErrors('capture_token');

        [$other] = $this->participant();
        $this->actingAs($other)->punch('in', ['capture_token' => $token, 'photo' => CameraJpeg::upload()])
            ->assertJsonValidationErrors('capture_token');
        $this->actingAs($user);
        $otherPlacement = Placement::factory()->active()->create([
            'intern_id' => $placement->intern_id, 'start_date' => '2026-12-02', 'end_date' => '2026-12-31',
        ]);
        $this->punch('in', ['capture_token' => $token, 'photo' => CameraJpeg::upload()])
            ->assertJsonValidationErrors('capture_token');
        $otherPlacement->delete();

        $this->punch('in', ['capture_token' => $token, 'photo' => CameraJpeg::upload()])->assertOk();
        $this->punch('in', ['capture_token' => $token, 'photo' => CameraJpeg::upload()])
            ->assertJsonValidationErrors('capture_token');
        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_day_boundary_invalidates_fresh_token_before_expiry(): void
    {
        [$user] = $this->participant();
        $this->actingAs($user);
        $this->travelTo(Carbon::parse('2026-12-03 23:59:00', 'Asia/Jakarta'));
        $token = $this->token();
        $this->travel(2)->minutes();
        $this->punch('in', ['capture_token' => $token, 'photo' => CameraJpeg::upload()])->assertJsonValidationErrors('capture_token');
    }

    public function test_exact_and_perceptual_duplicates_are_rejected_and_distinct_checkout_is_stamped(): void
    {
        [$user, $placement] = $this->participant();
        $file = CameraJpeg::upload();
        $checksum = hash('sha256', $file->get());
        $this->actingAs($user)->punch('in', ['capture_token' => $this->token(), 'photo' => $file])->assertOk();
        $attendance = $placement->attendances()->sole();
        $this->assertSame($checksum, $attendance->check_in_photo_sha256);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{16}$/', $attendance->check_in_photo_dhash);

        $this->travelTo(Carbon::parse('2026-12-03 16:00:00', 'Asia/Jakarta'));
        foreach ([CameraJpeg::upload(), CameraJpeg::upload('near')] as $upload) {
            $this->punch('out', ['capture_token' => $this->token('out'), 'photo' => $upload])
                ->assertJsonPath('errors.photo.0', AttendancePhotoService::DUPLICATE);
        }
        $this->assertDatabaseCount('attendances', 1);
        $this->assertCount(1, Storage::disk('local')->allFiles());
        $this->assertDatabaseHas('audit_logs', ['action' => 'attendance_photo_duplicate_rejected', 'user_id' => $user->id]);
        $this->punch('out', ['capture_token' => $this->token('out'), 'photo' => CameraJpeg::upload('different')])->assertOk();
        $attendance->refresh();
        $this->assertNotSame($attendance->check_in_photo_dhash, $attendance->check_out_photo_dhash);
        $stamped = Storage::disk('local')->get($attendance->check_out_photo);
        $image = imagecreatefromstring($stamped);
        $this->assertSame(288, imagesx($image));
        $this->assertGreaterThan(256, imagesy($image));
        $lightPixels = 0;
        for ($y = 256; $y < imagesy($image); $y++) {
            for ($x = 0; $x < imagesx($image); $x++) {
                $lightPixels += (int) ((imagecolorat($image, $x, $y) & 0xff) > 170);
            }
        }
        $this->assertGreaterThan(80, $lightPixels, 'The server-stamped footer must contain visible text.');
    }

    public function test_legacy_photos_are_compared_only_within_the_same_placement_and_recent_window(): void
    {
        [$user, $placement] = $this->participant();
        $placement->update(['start_date' => '2026-11-01']);
        $original = 'attendance/legacy.jpg';
        Storage::disk('local')->put($original, CameraJpeg::upload()->get());
        $legacy = Attendance::factory()->create([
            'placement_id' => $placement->id, 'date' => '2026-11-23', 'check_in_photo' => $original, 'check_out_photo' => null,
        ]);
        $this->actingAs($user)->punch('in', ['capture_token' => $this->token(), 'photo' => CameraJpeg::upload()])
            ->assertJsonPath('errors.photo.0', AttendancePhotoService::DUPLICATE);

        [$other] = $this->participant();
        $this->actingAs($other)->punch('in', ['capture_token' => $this->token(), 'photo' => CameraJpeg::upload()])->assertOk();
        $legacy->update(['date' => '2026-11-01']);
        $this->actingAs($user)->punch('in', ['capture_token' => $this->token(), 'photo' => CameraJpeg::upload()])->assertOk();
    }

    public function test_purge_accepts_null_photos_and_keeps_hash_metadata(): void
    {
        [, $placement] = $this->participant();
        $path = 'attendance/old.jpg';
        Storage::disk('local')->put($path, CameraJpeg::upload()->get());
        $legacy = Attendance::factory()->create([
            'placement_id' => $placement->id, 'date' => '2025-01-01', 'created_at' => '2025-01-01',
            'check_in_photo' => null, 'check_out_photo' => $path, 'check_out_photo_dhash' => '0000000000000000',
        ]);
        $this->artisan('photos:purge')->assertExitCode(0);
        Storage::disk('local')->assertMissing($path);
        $this->assertNull($legacy->refresh()->check_out_photo);
        $this->assertSame('0000000000000000', $legacy->check_out_photo_dhash);
    }

    public function test_mime_decode_dimensions_and_old_exif_are_validated(): void
    {
        [$user] = $this->participant();
        $this->actingAs($user);
        $old = CameraJpeg::upload(exifDate: '2026:12:03 07:49:59');
        $this->assertSame('2026:12:03 07:49:59', exif_read_data($old->getPathname(), 'EXIF', true)['EXIF']['DateTimeOriginal']);
        $this->punch('in', ['capture_token' => $this->token(), 'photo' => $old])
            ->assertJsonPath('errors.photo.0', 'Waktu pengambilan foto sudah lebih dari 10 menit atau tidak valid. Ambil foto ulang.');

        foreach ([
            UploadedFile::fake()->image('png.jpg.png', 288, 256),
            UploadedFile::fake()->image('tiny.jpg', 80, 80),
            UploadedFile::fake()->createWithContent('spoof.jpg', '%PDF-signed'),
        ] as $invalid) {
            $this->punch('in', ['capture_token' => $this->token(), 'photo' => $invalid])->assertJsonValidationErrors('photo');
        }
        $this->assertDatabaseCount('attendances', 0);
        $this->punch('in', ['capture_token' => $this->token(), 'photo' => CameraJpeg::upload(exifDate: '2026:12:03 07:50:00')])->assertOk();
    }

    public function test_off_mode_keeps_gps_and_outside_radius_evidence_without_photo(): void
    {
        [$user, $placement] = $this->participant();
        $this->actingAs($user)->get(route('in.attendance'))->assertOk()->assertSee('Ambil Foto')
            ->assertDontSee('type="file"', false)->assertSee('Koreksi Presensi');
        app(SettingService::class)->set('attendance_photo_mode', 'off');
        $this->get(route('in.attendance'))->assertOk()->assertDontSee('Aktifkan kamera')->assertDontSee('type="file"', false);
        $this->postJson(route('in.attendance.capture-token', 'in'))->assertForbidden();
        $this->punch('in', ['latitude' => -7.35])->assertOk();
        $attendance = $placement->attendances()->sole();
        $this->assertNull($attendance->check_in_photo);
        $this->assertSame(ApprovalStatus::PENDING, $attendance->approval_status);
        $this->get(route('in.attendance.photo', [$attendance, 'in']))->assertNotFound();
        $this->actingAs($placement->supervisor->user)->getJson(route('sv.approvals.outside-radius.data'))
            ->assertOk()->assertSee('OpenStreetMap')->assertDontSee('Foto masuk');
    }

    public function test_weekday_checkout_boundary_friday_override_and_fallback_are_server_enforced(): void
    {
        [$user] = $this->participant();
        app(SettingService::class)->setMany(['attendance_photo_mode' => 'off', 'min_check_out_time' => '16:15', 'min_check_out_time_friday' => '15:00']);
        $this->actingAs($user)->punch('in')->assertOk();
        $this->travelTo(Carbon::parse('2026-12-03 16:14:59', 'Asia/Jakarta'));
        $this->get(route('in.attendance'))->assertOk()->assertSee('mulai pukul 16:15')->assertSee('data-allowed="0"', false);
        $this->punch('out')->assertJsonPath('errors.attendance.0', 'Presensi pulang baru dapat dilakukan mulai pukul 16:15');
        $this->travel(1)->seconds();
        $this->punch('out')->assertOk();
        $this->punch('out')->assertJsonValidationErrors('attendance');

        $this->travelTo(Carbon::parse('2026-12-04 08:00:00', 'Asia/Jakarta'));
        $this->punch('in')->assertOk();
        $this->travelTo(Carbon::parse('2026-12-04 14:59:59', 'Asia/Jakarta'));
        $this->punch('out')->assertJsonPath('errors.attendance.0', 'Presensi pulang baru dapat dilakukan mulai pukul 15:00');
        $this->travel(1)->seconds();
        app(SettingService::class)->set('min_check_out_time_friday', null);
        $this->punch('out')->assertJsonPath('errors.attendance.0', 'Presensi pulang baru dapat dilakukan mulai pukul 16:15');
        app(SettingService::class)->set('min_check_out_time_friday', '15:00');
        $this->punch('out')->assertOk();
    }

    public function test_settings_validate_photo_mode_and_minimum_times(): void
    {
        $this->actingAs(User::factory()->hrAdmin()->create());
        $settings = [
            'min_attendance_percent' => 80, 'check_in_time' => '08:00', 'late_tolerance_minutes' => 15,
            'photo_retention_days' => 365, 'working_days' => '1,2,3,4,5',
            'attendance_photo_mode' => 'upload', 'min_check_out_time' => '07:59', 'min_check_out_time_friday' => '07:00',
        ];
        $this->put(route('hr.settings.update'), $settings)
            ->assertSessionHasErrors(['attendance_photo_mode', 'min_check_out_time', 'min_check_out_time_friday']);
        $this->put(route('hr.settings.update'), [...$settings, 'attendance_photo_mode' => 'off',
            'min_check_out_time' => '16:00', 'min_check_out_time_friday' => null])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('settings', ['name' => 'attendance_photo_mode', 'value' => 'off']);
    }

    private function participant(): array
    {
        $intern = Intern::factory()->create();
        $location = AttendanceLocation::factory()->create(['latitude' => -7.31987, 'longitude' => 112.7327, 'radius_m' => 100]);
        $placement = Placement::factory()->active()->create([
            'intern_id' => $intern->id, 'attendance_location_id' => $location->id,
            'start_date' => '2026-12-01', 'end_date' => '2026-12-31',
        ]);

        return [$intern->user, $placement];
    }

    private function token(string $type = 'in'): string
    {
        return $this->postJson(route('in.attendance.capture-token', $type))->assertOk()->json('token');
    }

    private function punch(string $type, array $data = [])
    {
        return $this->post(route($type === 'in' ? 'in.attendance.check-in' : 'in.attendance.check-out'),
            $data + ['latitude' => -7.31987, 'longitude' => 112.7327], ['Accept' => 'application/json']);
    }
}
