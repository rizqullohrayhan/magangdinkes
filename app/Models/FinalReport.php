<?php

namespace App\Models;

use App\Enums\FinalReportStatus;
use App\Traits\Auditable;
use Database\Factories\FinalReportFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinalReport extends Model
{
    /** @use HasFactory<FinalReportFactory> */
    use Auditable, HasFactory;

    protected $fillable = [
        'placement_id',
        'version',
        'file_path',
        'status',
        'revision_note',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'status' => FinalReportStatus::class,
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopeStatus(Builder $query, FinalReportStatus $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->status(FinalReportStatus::APPROVED);
    }
}
