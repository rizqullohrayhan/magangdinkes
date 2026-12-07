<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Traits\Auditable;
use Database\Factories\AttendanceCorrectionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stores attendance correction requests and processing decisions linked to attendance and the processing user.
 *
 * @property int $attendance_id
 * @property \App\Enums\ApprovalStatus $status
 */
class AttendanceCorrection extends Model
{
    /** @use HasFactory<AttendanceCorrectionFactory> */
    use Auditable, HasFactory;

    protected $fillable = [
        'attendance_id',
        'reason',
        'proposed_check_in_at',
        'proposed_check_out_at',
        'status',
        'processed_by',
        'processed_at',
        'note',
    ];

    /** Define Eloquent casts for attendance correction attributes. */
    protected function casts(): array
    {
        return [
            'proposed_check_in_at' => 'datetime',
            'proposed_check_out_at' => 'datetime',
            'status' => ApprovalStatus::class,
            'processed_at' => 'datetime',
        ];
    }

    /** Retrieve the attendance associated with this attendance correction. */
    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    /** Retrieve the user referenced by processed_by. */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /** Filter by the requested status. */
    public function scopeStatus(Builder $query, ApprovalStatus $status): Builder
    {
        return $query->where('status', $status);
    }

    /** Keep records with pending status. */
    public function scopePending(Builder $query): Builder
    {
        return $query->status(ApprovalStatus::PENDING);
    }
}
