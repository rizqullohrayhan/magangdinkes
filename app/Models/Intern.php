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

    protected function casts(): array
    {
        return [
            'education_level' => EducationLevel::class,
            'consented_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class);
    }

    public function scopeConsented(Builder $query): Builder
    {
        return $query->whereNotNull('consented_at');
    }
}
