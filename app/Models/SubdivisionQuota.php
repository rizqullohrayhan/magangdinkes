<?php

namespace App\Models;

use App\Traits\Auditable;
use Database\Factories\SubdivisionQuotaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stores placement capacity for a subdivision used by SDMK.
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
        'quota',
    ];

    /** Define Eloquent casts for subdivision quota attributes. */
    protected function casts(): array
    {
        return [
            'quota' => 'integer',
        ];
    }

    /** Retrieve the subdivision associated with this subdivision quota. */
    public function subdivision(): BelongsTo
    {
        return $this->belongsTo(Subdivision::class);
    }
}
