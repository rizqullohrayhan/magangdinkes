<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Enums\EducationLevel;
use App\Services\TrackingCodeGenerator;
use App\Traits\Auditable;
use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use Auditable, HasFactory;

    protected $fillable = [
        'intern_id',
        'full_name',
        'email',
        'phone',
        'student_number',
        'major',
        'education_level',
        'address',
        'institution_name',
        'institution_id',
        'preferred_division_id',
        'preferred_subdivision_id',
        'requested_start_date',
        'requested_end_date',
        'cover_letter_path',
        'cover_letter_number',
        'cover_letter_date',
        'cover_letter_signer_position',
        'cover_letter_place',
        'tracking_code',
        'status',
        'rejection_reason',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'education_level' => EducationLevel::class,
            'requested_start_date' => 'date',
            'requested_end_date' => 'date',
            'status' => ApplicationStatus::class,
            'verified_at' => 'datetime',
            'cover_letter_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Application $application): void {
            if (empty($application->tracking_code)) {
                $application->tracking_code = app(TrackingCodeGenerator::class)->generate();
            }
        });

        static::saving(function (Application $application): void {
            if ($application->preferred_subdivision_id !== null
                && ($application->isDirty('preferred_subdivision_id') || empty($application->preferred_division_id))
            ) {
                $divisionId = Subdivision::query()
                    ->whereKey($application->preferred_subdivision_id)
                    ->value('division_id');

                if ($divisionId !== null) {
                    $application->preferred_division_id = $divisionId;
                }
            }
        });

        static::created(function (Application $application): void {
            $application->members()->create($application->only([
                'full_name', 'email', 'phone', 'student_number', 'major', 'education_level', 'intern_id', 'rejection_reason',
            ]) + ['is_leader' => true, 'status' => $application->status ?? ApplicationStatus::SUBMITTED]);

            $application->histories()->create([
                'status' => $application->status ?? ApplicationStatus::SUBMITTED,
                'rejection_reason' => $application->rejection_reason,
                'note' => 'Pengajuan dibuat',
            ]);
        });
    }

    public function intern(): BelongsTo
    {
        return $this->belongsTo(Intern::class);
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function preferredDivision(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'preferred_division_id');
    }

    public function preferredSubdivision(): BelongsTo
    {
        return $this->belongsTo(Subdivision::class, 'preferred_subdivision_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ApplicationStatusHistory::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(ApplicationMember::class);
    }

    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class);
    }

    public function scopeSearch(Builder $query, string $search): Builder
    {
        $pattern = "%{$search}%";

        return $query->where(fn (Builder $group) => $group
            ->where('institution_name', 'like', $pattern)
            ->orWhere('tracking_code', 'like', $pattern)
            ->orWhereHas('members', fn (Builder $members) => $members
                ->where('full_name', 'like', $pattern)
                ->orWhere('student_number', 'like', $pattern)
                ->orWhere('email', 'like', $pattern)));
    }

    public function acceptanceLetter(): HasOne
    {
        return $this->hasOne(AcceptanceLetter::class);
    }

    public function placement(): HasOne
    {
        return $this->hasOne(Placement::class)->oldestOfMany();
    }

    public function scopeStatus(Builder $query, ApplicationStatus $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeSubmitted(Builder $query): Builder
    {
        return $query->status(ApplicationStatus::SUBMITTED);
    }

    public function scopeAccepted(Builder $query): Builder
    {
        return $query->status(ApplicationStatus::ACCEPTED);
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->status(ApplicationStatus::REJECTED);
    }
}
