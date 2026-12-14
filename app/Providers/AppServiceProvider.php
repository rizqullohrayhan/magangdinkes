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
use App\Policies\ProfilePolicy;
use App\Policies\ProjectPolicy;
use App\Policies\TaskPolicy;
use App\Services\MasterDataService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/** Registers model and master data policies with Gate and request throttles with RateLimiter at application boot. */
class AppServiceProvider extends ServiceProvider
{
    /** Provide the container registration hook for Laravel startup. */
    public function register(): void
    {
    }

    /**
     * Register application policies and the named rate limiters used by routes.
     *
     * The limiters key login, public forms, certificate verification and geocode
     * by IP. Bulk actions and password changes use the authenticated user ID.
     *
     * @return void
     */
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
        Gate::define('access-profile', [ProfilePolicy::class, 'access']);

        RateLimiter::for('email-change', fn (Request $request) => [
            Limit::perHour(5)->by('email-user-'.$request->user()->id),
            Limit::perHour(5)->by('email-ip-'.$request->ip()),
        ]);
        RateLimiter::for('email-pending', fn (Request $request) => [
            Limit::perHour(5)->by($request->operation.'-user-'.$request->user()->id),
            Limit::perHour(5)->by($request->operation.'-ip-'.$request->ip()),
        ]);
        RateLimiter::for('login', /** Share a ten-attempt per-minute limit across requests from the same IP. */ function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('public-forms', /** Allow twenty public form requests per minute per IP. */ function (Request $request): Limit {
            return Limit::perMinute(20)->by($request->ip());
        });
        RateLimiter::for('certificate-verification', /** Limit verification to twenty requests per minute per IP. */ fn (Request $request): Limit => Limit::perMinute(20)->by($request->ip()));
        RateLimiter::for('geocode', /** Limit geocoding to one request per second per IP. */ fn (Request $request): Limit => Limit::perSecond(1)->by($request->ip()));
        RateLimiter::for('bulk-actions', /** Limit bulk actions to twelve per minute per account or guest IP. */ fn (Request $request): Limit => Limit::perMinute(12)->by(($request->user()?->id ?? $request->ip()).':bulk'));
        RateLimiter::for('profile-password', /**
         * Limit password changes to five attempts per minute per account.
         *
         * @param Request $request
         * @return Limit
         */ fn (Request $request): Limit => Limit::perMinute(5)->by($request->user()->id));
    }
}
