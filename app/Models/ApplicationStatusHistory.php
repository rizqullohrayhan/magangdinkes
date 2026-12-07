<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Records application status snapshots and notes for tracking and SDMK review.
 *
 * @property int $application_id
 * @property \App\Enums\ApplicationStatus $status
 */
class ApplicationStatusHistory extends Model
{
    protected $fillable = [
        'application_id',
        'status',
        'rejection_reason',
        'note',
    ];

    /** Define Eloquent casts for application status history attributes. */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
        ];
    }

    /** Retrieve the application associated with this application status history. */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
