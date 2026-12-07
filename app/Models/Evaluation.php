<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Traits\Auditable;
use Closure;
use Database\Factories\EvaluationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

/**
 * Stores a placement's final score and lock state for supervisor assessment and SDMK unlocks. Owns evaluation_details.
 *
 * @property int $placement_id
 * @property string|null $final_score
 * @property \Illuminate\Support\Carbon|null $locked_at
 */
class Evaluation extends Model
{
    /** @use HasFactory<EvaluationFactory> */
    use Auditable, HasFactory;

    private static bool $authorizedUnlock = false;

    /**
     * Mark the callback as running inside an explicit evaluation unlock operation.
     *
     * Set the static flag for the duration of the callback and clear it in a
     * finally block. The updating hook still requires an authenticated hr_admin
     * clearing locked_at.
     *
     * @param Closure $callback Operation that may persist the unlock.
     * @return mixed The callback result.
     */
    public static function whileUnlocking(Closure $callback): mixed
    {
        self::$authorizedUnlock = true;
        try {
            return $callback();
        } finally {
            self::$authorizedUnlock = false;
        }
    }

    /**
     * Register an Eloquent update guard for evaluations whose original locked_at is set.
     *
     * Allow the update only when the authorized-unlock flag is set, the current
     * user is hr_admin and locked_at changes to null. The listener throws a
     * ValidationException on any other update to a previously locked evaluation.
     *
     * @return void
     * @see self::whileUnlocking()
     */
    protected static function booted(): void
    {
        static::updating(/**
         * Guard an already locked evaluation against updates outside an SDMK unlock.
         *
         * @param Evaluation $evaluation Pending update, including its original locked_at.
         * @return void
         * @throws ValidationException If the authorized unlock conditions are unmet.
         */ function (Evaluation $evaluation): void {
            if ($evaluation->getOriginal('locked_at') !== null) {
                $isHrUnlock = $evaluation->isDirty('locked_at')
                    && $evaluation->locked_at === null
                    && auth()->user()?->role === UserRole::HR_ADMIN
                    && self::$authorizedUnlock;

                if (! $isHrUnlock) {
                    throw ValidationException::withMessages(['evaluation' => 'Penilaian terkunci dan hanya dapat dibuka kembali oleh SDMK.']);
                }
            }
        });
    }

    protected $fillable = [
        'placement_id',
        'final_score',
        'evaluated_by',
        'locked_at',
        'locked_by',
    ];

    /** Define Eloquent casts for evaluation attributes. */
    protected function casts(): array
    {
        return [
            'final_score' => 'decimal:2',
            'locked_at' => 'datetime',
        ];
    }

    /** Retrieve the placement associated with this evaluation. */
    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }

    /** Retrieve the user referenced by evaluated_by. */
    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }

    /** Retrieve the user referenced by locked_by. */
    public function locker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    /** Retrieve the component scores for this evaluation. */
    public function details(): HasMany
    {
        return $this->hasMany(EvaluationDetail::class);
    }

    /** Keep evaluations with a recorded locked_at timestamp. */
    public function scopeLocked(Builder $query): Builder
    {
        return $query->whereNotNull('locked_at');
    }

    /** Keep evaluations with no locked_at timestamp. */
    public function scopeUnlocked(Builder $query): Builder
    {
        return $query->whereNull('locked_at');
    }
}
