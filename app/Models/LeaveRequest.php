<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\LeaveType;
use App\Traits\Auditable;
use Database\Factories\LeaveRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stores permission or sick leave for a placement and the processing decision from SDMK or the assigned supervisor.
 *
 * @property int $placement_id
 * @property \App\Enums\ApprovalStatus $status
 */
class LeaveRequest extends Model
{
    /** @use HasFactory<LeaveRequestFactory> */
    use Auditable, HasFactory;

    protected $fillable = [
        'placement_id',
        'type',
        'start_date',
        'end_date',
        'reason',
        'attachment_path',
        'status',
        'processed_by',
        'processed_at',
        'note',
    ];

    /** Define Eloquent casts for leave request attributes. */
    protected function casts(): array
    {
        return [
            'type' => LeaveType::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'status' => ApprovalStatus::class,
            'processed_at' => 'datetime',
        ];
    }

    /**
     * Identify PDF attachments from the extension generated for the validated upload.
     *
     * @return bool Whether the attachment can be shown in the PDF viewer.
     */
    public function hasPdfAttachment(): bool
    {
        return strcasecmp(pathinfo($this->attachment_path ?? '', PATHINFO_EXTENSION), 'pdf') === 0;
    }

    /** Retrieve the placement associated with this leave request. */
    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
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
