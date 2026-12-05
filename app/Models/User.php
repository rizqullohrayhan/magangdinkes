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
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function supervisor(): HasOne
    {
        return $this->hasOne(Supervisor::class);
    }

    public function intern(): HasOne
    {
        return $this->hasOne(Intern::class);
    }

    public function verifiedApplications(): HasMany
    {
        return $this->hasMany(Application::class, 'verified_by');
    }

    public function approvedAttendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'approved_by');
    }

    public function processedAttendanceCorrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class, 'processed_by');
    }

    public function processedLeaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class, 'processed_by');
    }

    public function createdProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'created_by');
    }

    public function taskComments(): HasMany
    {
        return $this->hasMany(TaskComment::class);
    }

    public function validatedActivityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'validated_by');
    }

    public function reviewedFinalReports(): HasMany
    {
        return $this->hasMany(FinalReport::class, 'reviewed_by');
    }

    public function evaluatedEvaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'evaluated_by');
    }

    public function lockedEvaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'locked_by');
    }

    public function requestedCertificates(): HasMany
    {
        return $this->hasMany(Certificate::class, 'requested_by');
    }

    public function approvedCertificates(): HasMany
    {
        return $this->hasMany(Certificate::class, 'approved_by');
    }

    public function issuedCertificates(): HasMany
    {
        return $this->hasMany(Certificate::class, 'issued_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOfRole(Builder $query, UserRole $role): Builder
    {
        return $query->where('role', $role);
    }

    public function dashboardRoute(): string
    {
        return match ($this->role) {
            UserRole::HR_ADMIN => 'hr.dashboard',
            UserRole::SUPERVISOR => 'sv.dashboard',
            UserRole::INTERN => 'in.dashboard',
            UserRole::EXECUTIVE => 'ex.dashboard',
        };
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new QueuedResetPasswordNotification($token));
    }
}
