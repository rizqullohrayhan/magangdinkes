<?php

namespace App\Models;

use App\Traits\Auditable;
use Carbon\CarbonInterface;
use Database\Factories\SubdivisionQuotaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stores placement capacity for a subdivision over an inclusive date period used by SDMK.
 *
 * @property int $subdivision_id
 * @property int $quota
 */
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

    /** Define Eloquent casts for subdivision quota attributes. */
    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'quota' => 'integer',
        ];
    }

    /** Retrieve the subdivision associated with this subdivision quota. */
    public function subdivision(): BelongsTo
    {
        return $this->belongsTo(Subdivision::class);
    }

    /** Keep quota periods containing the date, including both endpoints. */
    public function scopeForDate(Builder $query, CarbonInterface|string $date): Builder
    {
        $dateString = $date instanceof CarbonInterface ? $date->toDateString() : $date;

        return $query->whereDate('period_start', '<=', $dateString)
            ->whereDate('period_end', '>=', $dateString);
    }

    /** Keep quota periods covering today's date. */
    public function scopeActivePeriod(Builder $query): Builder
    {
        return $query->forDate(now());
    }
}
