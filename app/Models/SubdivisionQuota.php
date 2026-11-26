<?php

namespace App\Models;

use App\Traits\Auditable;
use Carbon\CarbonInterface;
use Database\Factories\SubdivisionQuotaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubdivisionQuota extends Model
{
    /** @use HasFactory<SubdivisionQuotaFactory> */
    use Auditable, HasFactory;

    protected $fillable = [
        'subdivision_id',
        'period_start',
        'period_end',
        'quota',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'quota' => 'integer',
        ];
    }

    public function subdivision(): BelongsTo
    {
        return $this->belongsTo(Subdivision::class);
    }

    public function scopeForDate(Builder $query, CarbonInterface|string $date): Builder
    {
        $dateString = $date instanceof CarbonInterface ? $date->toDateString() : $date;

        return $query->whereDate('period_start', '<=', $dateString)
            ->whereDate('period_end', '>=', $dateString);
    }

    public function scopeActivePeriod(Builder $query): Builder
    {
        return $query->forDate(now());
    }
}
