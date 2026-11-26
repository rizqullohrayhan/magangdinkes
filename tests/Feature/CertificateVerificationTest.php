<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\Evaluation;
use App\Models\FinalReport;
use App\Models\LeaveRequest;
use App\Models\Placement;
use App\Models\User;
use App\Services\CertificateWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CertificateVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_verification_shows_only_minimum_fields_and_revoked_status(): void
    {
        $certificate = Certificate::factory()->revoked()->create(['printed_name' => 'Nama Tertera', 'number' => 'SERT/DINKES/2026/0001']);
        $response = $this->get(route('certificate.verify.code', $certificate->verification_code));
        $response->assertOk()->assertSee('Nama Tertera')->assertSee('SERT/DINKES/2026/0001')->assertSee('DICABUT')
            ->assertDontSee($certificate->placement->intern->student_number)->assertDontSee($certificate->placement->intern->phone);
    }

    public function test_intern_cannot_download_another_intern_certificate(): void
    {
        Storage::fake('local');
        $certificate = Certificate::factory()->issued()->create(['file_path' => 'certificates/private.pdf']);
        Storage::disk('local')->put('certificates/private.pdf', '%PDF test');
        $other = User::factory()->intern()->create();
        $this->actingAs($other)->get(route('in.certificate.download', $certificate))->assertForbidden();
    }

    public function test_issued_certificate_numbers_increment_in_sequence(): void
    {
        Storage::fake('local');
        Notification::fake();
        $actor = User::factory()->executive()->create();
        $issued = [];
        foreach (range(1, 2) as $i) {
            $placement = Placement::factory()->completed()->create();
            Evaluation::factory()->create(['placement_id' => $placement->id, 'locked_at' => now(), 'locked_by' => $actor->id]);
            FinalReport::factory()->approved()->create(['placement_id' => $placement->id]);
            $certificate = Certificate::factory()->requested()->create(['placement_id' => $placement->id]);
            $issued[] = app(CertificateWorkflowService::class)->decide($certificate, $actor, true);
        }
        $this->assertSame('SERT/DINKES/'.now()->year.'/0001', $issued[0]->number);
        $this->assertSame('SERT/DINKES/'.now()->year.'/0002', $issued[1]->number);
        $this->assertSame('completed', $issued[0]->placement->fresh()->status->value);
        Storage::disk('local')->assertExists($issued[0]->file_path);
    }

    public function test_certificate_request_is_rejected_without_locked_evaluation_and_approved_report(): void
    {
        $placement = Placement::factory()->completed()->create();
        $this->expectException(ValidationException::class);
        app(CertificateWorkflowService::class)->request($placement, User::factory()->hrAdmin()->create());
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
