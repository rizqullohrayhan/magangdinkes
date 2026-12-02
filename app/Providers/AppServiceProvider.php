<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\Evaluation;
use App\Models\FinalReport;
use App\Models\LeaveRequest;
use App\Models\Placement;
use App\Models\Project;
use App\Models\Task;
use App\Policies\ActivityLogPolicy;
use App\Policies\ApplicationPolicy;
use App\Policies\AttendancePolicy;
use App\Policies\CertificatePolicy;
use App\Policies\EvaluationPolicy;
use App\Policies\FinalReportPolicy;
use App\Policies\LeaveRequestPolicy;
use App\Policies\MasterDataPolicy;
use App\Policies\PlacementPolicy;
use App\Policies\ProjectPolicy;
use App\Policies\TaskPolicy;
use App\Services\MasterDataService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Application::class, ApplicationPolicy::class);
        Gate::policy(Placement::class, PlacementPolicy::class);
        Gate::policy(Attendance::class, AttendancePolicy::class);
        Gate::policy(LeaveRequest::class, LeaveRequestPolicy::class);
        Gate::policy(ActivityLog::class, ActivityLogPolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(Task::class, TaskPolicy::class);
        Gate::policy(FinalReport::class, FinalReportPolicy::class);
        Gate::policy(Evaluation::class, EvaluationPolicy::class);
        Gate::policy(Certificate::class, CertificatePolicy::class);
        Gate::policy(MasterDataService::class, MasterDataPolicy::class);

        RateLimiter::for('login', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('public-forms', function (Request $request): Limit {
            return Limit::perMinute(20)->by($request->ip());
        });
        RateLimiter::for('certificate-verification', fn (Request $request): Limit => Limit::perMinute(20)->by($request->ip()));
        RateLimiter::for('geocode', fn (Request $request): Limit => Limit::perSecond(1)->by($request->ip()));
        RateLimiter::for('bulk-actions', fn (Request $request): Limit => Limit::perMinute(12)->by(($request->user()?->id ?? $request->ip()).':bulk'));
    }
}
