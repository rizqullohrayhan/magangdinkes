<?php

namespace App\Models;

use App\Enums\PlacementStatus;
use App\Traits\Auditable;
use Database\Factories\PlacementFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Represents an intern assignment to a subdivision, supervisor and attendance location. Connects the application_member to attendance, work, evaluation and certificate records.
 *
 * @property int $intern_id
 * @property int $application_id
 * @property int $subdivision_id
 * @property int|null $application_member_id
 * @property int $supervisor_id
 * @property \App\Enums\PlacementStatus $status
 */
class Placement extends Model
{
    /** @use HasFactory<PlacementFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'application_id',
        'application_member_id',
        'intern_id',
        'subdivision_id',
        'supervisor_id',
        'attendance_location_id',
        'start_date',
        'end_date',
        'cancelled_by',
        'cancelled_at',
        'cancellation_reason',
        'cancellation_effective_date',
        'status',
    ];

    /** Define Eloquent casts for placement attributes. */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'cancellation_effective_date' => 'date',
            'cancelled_at' => 'datetime',
            'status' => PlacementStatus::class,
        ];
    }

    /** Retrieve the application associated with this placement. */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    /** Retrieve the application member associated with this placement. */
    public function applicationMember(): BelongsTo
    {
        return $this->belongsTo(ApplicationMember::class);
    }

    /** Retrieve the intern associated with this placement. */
    public function intern(): BelongsTo
    {
        return $this->belongsTo(Intern::class);
    }

    /** Retrieve the subdivision associated with this placement. */
    public function subdivision(): BelongsTo
    {
        return $this->belongsTo(Subdivision::class);
    }

    /** Retrieve the supervisor associated with this placement. */
    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Supervisor::class);
    }

    /** Retrieve the attendance location associated with this placement. */
    public function attendanceLocation(): BelongsTo
    {
        return $this->belongsTo(AttendanceLocation::class);
    }

    /** Retrieve attendances associated with this placement. */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /** Retrieve leave requests associated with this placement. */
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /** Retrieve project members associated with this placement. */
    public function projectMembers(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    /** Retrieve projects joined through project_members. */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_members')->withTimestamps();
    }

    /** Retrieve tasks associated with this placement. */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_to');
    }

    /** Retrieve activity logs associated with this placement. */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /** Retrieve final report products associated with this placement. */
    public function finalReportProducts(): HasMany
    {
        return $this->hasMany(FinalReportProduct::class)->orderBy('sort_order')->orderBy('id');
    }

    /** Retrieve final reports associated with this placement. */
    public function finalReports(): HasMany
    {
        return $this->hasMany(FinalReport::class);
    }

    /** Retrieve the evaluation associated with this placement. */
    public function evaluation(): HasOne
    {
        return $this->hasOne(Evaluation::class);
    }

    /** Retrieve the certificate draft request associated with this placement. */
    public function certificateDraftRequest(): HasOne
    {
        return $this->hasOne(CertificateDraftRequest::class);
    }

    /** Retrieve the certificate associated with this placement. */
    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class);
    }

    /** Filter by the requested status. */
    public function scopeStatus(Builder $query, PlacementStatus $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Exclude cancellations from operational queries while keeping historical data available.
     *
     * @param Builder $query Placement records.
     * @return Builder
     */
    public function scopeCountable(Builder $query): Builder
    {
        return $query->where('placements.status', '!=', PlacementStatus::CANCELLED);
    }

    /** Keep only countable placements with active status. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->countable()->status(PlacementStatus::ACTIVE);
    }

    /** Keep completed placements. */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->status(PlacementStatus::COMPLETED);
    }

    /** Keep placements assigned to the given supervisor_id. */
    public function scopeForSupervisor(Builder $query, int $supervisorId): Builder
    {
        return $query->where('supervisor_id', $supervisorId);
    }
}
