<?php

namespace App\Models;

use App\Enums\EducationLevel;
use Database\Factories\InternFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Stores the intern profile and consent data linked to a user, institution, applications and placements.
 *
 * @property int $user_id
 * @property int|null $institution_id
 * @property \App\Enums\EducationLevel $education_level
 */
class Intern extends Model
{
    /** @use HasFactory<InternFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'institution_id',
        'institution_name',
        'student_number',
        'major',
        'education_level',
        'phone',
        'address',
        'consented_at',
    ];

    /** Define Eloquent casts for intern attributes. */
    protected function casts(): array
    {
        return [
            'education_level' => EducationLevel::class,
            'consented_at' => 'datetime',
        ];
    }

    /** Retrieve the user associated with this intern. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Retrieve the institution associated with this intern. */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /** Retrieve applications associated with this intern. */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /** Retrieve placements associated with this intern. */
    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class);
    }

    /** Keep interns with a recorded consented_at timestamp. */
    public function scopeConsented(Builder $query): Builder
    {
        return $query->whereNotNull('consented_at');
    }
}
