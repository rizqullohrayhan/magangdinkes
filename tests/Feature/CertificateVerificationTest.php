<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\LeaveRequest;
use App\Models\Placement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CertificateVerificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Verify a public certificate result contains minimum details and the shared footer.
     *
     * @return void
     */
    public function test_public_verification_shows_only_minimum_fields_and_revoked_status(): void
    {
        $certificate = Certificate::factory()->revoked()->create(['printed_name' => 'Nama Tertera', 'number' => 'SERT/DINKES/2026/0001']);
        $response = $this->get(route('certificate.verify.code', $certificate->verification_code));
        $response->assertOk()->assertSee('Nama Tertera')->assertSee('SERT/DINKES/2026/0001')->assertSee('DICABUT')
            ->assertDontSee($certificate->placement->intern->student_number)->assertDontSee($certificate->placement->intern->phone)
            ->assertSee('<nav class="foot-links" aria-label="Navigasi footer">', false)
            ->assertSee('class="foot-bottom"', false);
    }

    public function test_intern_cannot_download_another_intern_certificate(): void
    {
        Storage::fake('local');
        $certificate = Certificate::factory()->issued()->create(['file_path' => 'certificates/private.pdf']);
        Storage::disk('local')->put('certificates/private.pdf', '%PDF test');
        $other = User::factory()->intern()->create();
        $this->actingAs($other)->get(route('in.certificate.download', $certificate))->assertForbidden();
    }

    public function test_absent_command_does_not_overwrite_an_approved_leave_day(): void
    {
        $date = now()->startOfWeek()->addWeekday()->toDateString();
        $placement = Placement::factory()->active()->create(['start_date' => $date, 'end_date' => $date]);
        LeaveRequest::factory()->approved()->create(['placement_id' => $placement->id, 'start_date' => $date, 'end_date' => $date]);
        Artisan::call('attendance:mark-absent', ['--date' => $date]);
        $this->assertSame(0, Attendance::query()->where('placement_id', $placement->id)->whereDate('date', $date)->count());
    }
}
