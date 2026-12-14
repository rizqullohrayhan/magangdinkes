<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Notifications\QueuedResetPasswordNotification;
use App\Traits\Auditable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Represents an authenticated account. Its users.role value drives middleware, policies and dashboard routing, with separate intern and supervisor profiles.
 *
 * @property \App\Enums\UserRole $role
 * @property bool $is_active
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'profile_photo_path',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /** Define Eloquent casts for user attributes. */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'email_changed_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /** Retrieve the supervisor associated with this user. */
    public function supervisor(): HasOne
    {
        return $this->hasOne(Supervisor::class);
    }

    /** Retrieve the intern associated with this user. */
    public function intern(): HasOne
    {
        return $this->hasOne(Intern::class);
    }

    /** Retrieve applications verified by this user. */
    public function verifiedApplications(): HasMany
    {
        return $this->hasMany(Application::class, 'verified_by');
    }

    /** Retrieve attendance records approved by this user. */
    public function approvedAttendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'approved_by');
    }

    /** Retrieve attendance correction requests processed by this user. */
    public function processedAttendanceCorrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class, 'processed_by');
    }

    /** Retrieve leave requests processed by this user. */
    public function processedLeaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class, 'processed_by');
    }

    /** Retrieve projects created by this user. */
    public function createdProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'created_by');
    }

    /** Retrieve task comments associated with this user. */
    public function taskComments(): HasMany
    {
        return $this->hasMany(TaskComment::class);
    }

    /** Retrieve activity logs validated by this user. */
    public function validatedActivityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'validated_by');
    }

    /** Retrieve final reports reviewed by this user. */
    public function reviewedFinalReports(): HasMany
    {
        return $this->hasMany(FinalReport::class, 'reviewed_by');
    }

    /** Retrieve evaluations scored by this user. */
    public function evaluatedEvaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'evaluated_by');
    }

    /** Retrieve evaluations locked by this user. */
    public function lockedEvaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'locked_by');
    }

    /** Retrieve certificates with this user as requester. */
    public function requestedCertificates(): HasMany
    {
        return $this->hasMany(Certificate::class, 'requested_by');
    }

    /** Retrieve certificates with this user as approver. */
    public function approvedCertificates(): HasMany
    {
        return $this->hasMany(Certificate::class, 'approved_by');
    }

    /** Retrieve certificates issued by this user. */
    public function issuedCertificates(): HasMany
    {
        return $this->hasMany(Certificate::class, 'issued_by');
    }

    /** Retrieve audit log entries attributed to this user. */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    /** Keep records flagged is_active. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Filter users by the requested role. */
    public function scopeOfRole(Builder $query, UserRole $role): Builder
    {
        return $query->where('role', $role);
    }

    /** Return the named dashboard route for the stored users.role. */
    public function dashboardRoute(): string
    {
        return match ($this->role) {
            UserRole::HR_ADMIN => 'hr.dashboard',
            UserRole::SUPERVISOR => 'sv.dashboard',
            UserRole::INTERN => 'in.dashboard',
            UserRole::EXECUTIVE => 'ex.dashboard',
        };
    }

    /**
     * Dispatch the queued password reset notification for this account.
     *
     * @param string $token Password broker token included in the reset link.
     * @return void
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new QueuedResetPasswordNotification($token));
    }
}
