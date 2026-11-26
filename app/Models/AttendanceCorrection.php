<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Traits\Auditable;
use Database\Factories\AttendanceCorrectionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    protected function casts(): array
    {
        return [
            'proposed_check_in_at' => 'datetime',
            'proposed_check_out_at' => 'datetime',
            'status' => ApprovalStatus::class,
            'processed_at' => 'datetime',
        ];
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function scopeStatus(Builder $query, ApprovalStatus $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->status(ApprovalStatus::PENDING);
    }
}
