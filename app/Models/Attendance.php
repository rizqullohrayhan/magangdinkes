<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\AttendanceStatus;
use App\Traits\Auditable;
use Carbon\CarbonInterface;
use Database\Factories\AttendanceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attendance extends Model
{
    /** @use HasFactory<AttendanceFactory> */
    use Auditable, HasFactory;

    protected $fillable = [
        'placement_id',
        'date',
        'check_in_at',
        'check_out_at',
        'check_in_photo',
        'check_out_photo',
        'check_in_photo_sha256',
        'check_out_photo_sha256',
        'check_in_photo_dhash',
        'check_out_photo_dhash',
        'check_in_latitude',
        'check_in_longitude',
        'check_out_latitude',
        'check_out_longitude',
        'check_in_distance_m',
        'check_out_distance_m',
        'radius_snapshot_m',
        'status',
        'approval_status',
        'approved_by',
        'approved_at',
        'note',
        'is_suspect_gps',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'check_in_latitude' => 'decimal:7',
            'check_in_longitude' => 'decimal:7',
            'check_out_latitude' => 'decimal:7',
            'check_out_longitude' => 'decimal:7',
            'check_in_distance_m' => 'integer',
            'check_out_distance_m' => 'integer',
            'radius_snapshot_m' => 'integer',
            'status' => AttendanceStatus::class,
            'approval_status' => ApprovalStatus::class,
            'approved_at' => 'datetime',
            'is_suspect_gps' => 'boolean',
        ];
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class);
    }

    public function scopeForDate(Builder $query, CarbonInterface|string $date): Builder
    {
        $dateString = $date instanceof CarbonInterface ? $date->toDateString() : $date;

        return $query->whereDate('date', $dateString);
    }

    public function scopePendingApproval(Builder $query): Builder
    {
        return $query->where('approval_status', ApprovalStatus::PENDING);
    }

    public function scopeOutsideRadius(Builder $query): Builder
    {
        return $query->where('status', AttendanceStatus::OUTSIDERADIUS);
    }
}
