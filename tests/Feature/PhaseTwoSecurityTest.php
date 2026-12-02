<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Evaluation;
use App\Models\FinalReport;
use App\Models\LeaveRequest;
use App\Models\Placement;
use App\Models\Project;
use App\Models\Setting;
use App\Models\Task;
use App\Models\User;
use App\Policies\ActivityLogPolicy;
use App\Policies\ApplicationPolicy;
use App\Policies\AttendancePolicy;
use App\Policies\CertificatePolicy;
use App\Policies\EvaluationPolicy;
use App\Policies\FinalReportPolicy;
use App\Policies\LeaveRequestPolicy;
use App\Policies\PlacementPolicy;
use App\Policies\ProjectPolicy;
use App\Policies\TaskPolicy;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PhaseTwoSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_redirects_to_each_role_dashboard_and_records_login_logout(): void
    {
        $dashboards = [
            [UserRole::HR_ADMIN, 'hr.dashboard'],
            [UserRole::SUPERVISOR, 'sv.dashboard'],
            [UserRole::INTERN, 'in.dashboard'],
            [UserRole::EXECUTIVE, 'ex.dashboard'],
        ];

        foreach ($dashboards as [$role, $route]) {
            $user = User::factory()->create(['role' => $role, 'email' => $role->value.'@example.test']);
            $response = $this->withSession(['captcha_answer' => 7])->post(route('login.submit'), [
                'email' => $user->email,
                'password' => 'password',
                'captcha' => '7',
            ]);

            $response->assertRedirect(route($route));
            $this->assertNotNull($user->fresh()->last_login_at);
            $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'login']);
            $this->get(route($route))->assertOk();

            $this->post(route('logout'))->assertRedirect(route('login'));
            $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'logout']);
        }
    }

    public function test_inactive_user_is_denied_login_and_cross_role_dashboard_returns_forbidden(): void
    {
        $inactive = User::factory()->inactive()->create();
        $this->withSession(['captcha_answer' => 7])->from(route('login'))->post(route('login.submit'), [
            'email' => $inactive->email,
            'password' => 'password',
            'captcha' => '7',
        ])->assertSessionHasErrors(['email' => __('auth.inactive')]);

        $this->actingAs($inactive)->get(route('in.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors();

        $intern = User::factory()->intern()->create();
        $this->actingAs($intern)->get(route('hr.dashboard'))->assertForbidden();
        $this->get(route('in.dashboard'))->assertOk();
    }

    public function test_invalid_captcha_is_rejected_before_authentication(): void
    {
        $user = User::factory()->hrAdmin()->create();

        $this->withSession(['captcha_answer' => 15])->from(route('login'))->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'password',
            'captcha' => '14',
        ])->assertSessionHasErrors([
            'captcha' => 'Verifikasi keamanan (captcha) tidak valid, silakan coba lagi.',
        ]);

        $this->assertGuest();
        $this->assertDatabaseMissing('audit_logs', ['action' => 'login', 'user_id' => $user->id]);
    }

    public function test_login_attempts_are_throttled(): void
    {
        $user = User::factory()->create();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->withSession(['captcha_answer' => 7])->post(route('login.submit'), [
                'email' => $user->email,
                'password' => 'incorrect',
                'captcha' => '7',
            ])->assertSessionHasErrors('email');
        }

        $this->withSession(['captcha_answer' => 7])->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'password',
            'captcha' => '7',
        ])->assertSessionHasErrors('email');
    }

    public function test_password_reset_changes_the_hashed_password(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'password_reset']);
    }

    public function test_supervisor_can_only_view_placements_assigned_to_them_and_policies_are_registered(): void
    {
        $placement = Placement::factory()->create();
        $owner = $placement->supervisor->user;
        $otherPlacement = Placement::factory()->create();
        $other = $otherPlacement->supervisor->user;
        $this->assertTrue(Gate::forUser($owner)->allows('view', $placement));
        $this->assertFalse(Gate::forUser($owner)->allows('view', $otherPlacement));
        $this->assertTrue(Gate::forUser(User::factory()->hrAdmin()->create())->allows('view', $placement));
        $this->assertTrue(Gate::forUser(User::factory()->executive()->create())->allows('view', $placement));
        $this->assertTrue(Gate::forUser($placement->intern->user)->allows('view', $placement));
        $this->assertFalse(Gate::forUser(User::factory()->intern()->create())->allows('view', $placement));
        $this->assertSame(PlacementPolicy::class, get_class(Gate::getPolicyFor(Placement::class)));

        $expected = [
            Application::class => ApplicationPolicy::class,
            Placement::class => PlacementPolicy::class,
            Attendance::class => AttendancePolicy::class,
            LeaveRequest::class => LeaveRequestPolicy::class,
            ActivityLog::class => ActivityLogPolicy::class,
            Project::class => ProjectPolicy::class,
            Task::class => TaskPolicy::class,
            FinalReport::class => FinalReportPolicy::class,
            Evaluation::class => EvaluationPolicy::class,
            Certificate::class => CertificatePolicy::class,
        ];

        foreach ($expected as $model => $policy) {
            $this->assertInstanceOf($policy, Gate::getPolicyFor($model));
        }
    }

    public function test_audit_log_sanitizes_sensitive_attributes(): void
    {
        $user = User::factory()->create();

        app(AuditLogger::class)->log(
            action: 'security_check',
            tableName: 'users',
            recordId: $user->id,
            newValues: [
                'password' => 'secret',
                'remember_token' => 'token',
                'two_factor_secret' => 'otp-secret',
                'two_factor_recovery_codes' => 'codes',
                'email' => $user->email,
            ],
        );

        $audit = AuditLog::query()->where('action', 'security_check')->firstOrFail();
        $this->assertSame('***', $audit->new_values['password']);
        $this->assertSame('***', $audit->new_values['remember_token']);
        $this->assertSame('***', $audit->new_values['two_factor_secret']);
        $this->assertSame('***', $audit->new_values['two_factor_recovery_codes']);
        $this->assertSame($user->email, $audit->new_values['email']);
    }

    public function test_local_demo_role_switch_impersonates_a_real_account(): void
    {
        $admin = User::factory()->hrAdmin()->create();
        $intern = User::factory()->intern()->create();
        app()->detectEnvironment(fn () => 'local');
        config(['app.demo_roles' => true, 'app.demo_accounts.intern' => $intern->email]);

        $this->actingAs($admin)->get(route('hr.dashboard'));
        $csrf = csrf_token();
        $this->withSession(['_token' => $csrf])->post(route('auth.demo-impersonate'), ['role' => 'intern', '_token' => $csrf])
            ->assertRedirect(route('in.dashboard'));

        $this->assertAuthenticatedAs($intern);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $intern->id, 'action' => 'impersonate']);
    }

    public function test_general_settings_save_through_service_and_audit_log_filters_are_read_only(): void
    {
        $admin = User::factory()->hrAdmin()->create();
        $this->actingAs($admin)->put(route('hr.settings.update'), [
            'min_attendance_percent' => 85,
            'check_in_time' => '08:15',
            'late_tolerance_minutes' => 10,
            'photo_retention_days' => 400,
            'working_days' => '1,2,3,4,5',
        ])->assertRedirect();

        $this->assertSame('85', Setting::getValue('min_attendance_percent'));
        $this->assertDatabaseHas('audit_logs', ['table_name' => 'settings', 'action' => 'created']);

        $this->get(route('hr.audit-logs', ['user_id' => $admin->id, 'from' => now()->toDateString(), 'to' => now()->toDateString()]))
            ->assertOk()
            ->assertSee('Audit Log');
    }

    public function test_dashboard_pending_application_count_comes_from_database(): void
    {
        $admin = User::factory()->hrAdmin()->create();
        Application::factory()->submitted()->create();

        $this->actingAs($admin)->get(route('hr.dashboard'))
            ->assertOk()
            ->assertSee('Pengajuan Menunggu')
            ->assertSee('<b>1</b>', false);
    }
}
