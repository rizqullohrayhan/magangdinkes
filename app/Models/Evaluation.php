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

class Evaluation extends Model
{
    /** @use HasFactory<EvaluationFactory> */
    use Auditable, HasFactory;

    private static bool $authorizedUnlock = false;

    public static function whileUnlocking(Closure $callback): mixed
    {
        self::$authorizedUnlock = true;
        try {
            return $callback();
        } finally {
            self::$authorizedUnlock = false;
        }
    }

    protected static function booted(): void
    {
        static::updating(function (Evaluation $evaluation): void {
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

    protected function casts(): array
    {
        return [
            'final_score' => 'decimal:2',
            'locked_at' => 'datetime',
        ];
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }

    public function locker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(EvaluationDetail::class);
    }

    public function scopeLocked(Builder $query): Builder
    {
        return $query->whereNotNull('locked_at');
    }

    public function scopeUnlocked(Builder $query): Builder
    {
        return $query->whereNull('locked_at');
    }
}
