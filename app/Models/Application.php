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

/**
 * Stores the application header and tracking data used by public intake and SDMK verification. Groups application_members, status history and placements.
 *
 * @property string $tracking_code
 * @property string|null $address
 * @property \App\Enums\EducationLevel $education_level
 * @property \App\Enums\ApplicationStatus $status
 * @property int|null $preferred_subdivision_id
 * @property int|null $preferred_division_id
 */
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

    /** Define Eloquent casts for application attributes. */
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

    /**
     * Register Eloquent hooks to initialize tracking, division preference and the initial application records.
     *
     * The creating hook generates a missing tracking_code. The saving hook looks
     * up division_id when the subdivision changes or preferred_division_id is
     * empty. After insert, create the leader application_member and the initial
     * status history, using submitted as the fallback status.
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::creating(/** Assign a generated tracking_code when the caller supplies none. */ function (Application $application): void {
            if (empty($application->tracking_code)) {
                $application->tracking_code = app(TrackingCodeGenerator::class)->generate();
            }
        });

        static::saving(/** Resolve the preferred division from a changed or incomplete subdivision preference. */ function (Application $application): void {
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

        static::created(/** Insert the leader application_member and initial status history. */ function (Application $application): void {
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

    /** Retrieve the intern referenced directly by applications.intern_id. */
    public function intern(): BelongsTo
    {
        return $this->belongsTo(Intern::class);
    }

    /** Retrieve the institution associated with this application. */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /** Retrieve the division referenced by preferred_division_id. */
    public function preferredDivision(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'preferred_division_id');
    }

    /** Retrieve the subdivision referenced by preferred_subdivision_id. */
    public function preferredSubdivision(): BelongsTo
    {
        return $this->belongsTo(Subdivision::class, 'preferred_subdivision_id');
    }

    /** Retrieve the user referenced by verified_by. */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /** Retrieve the application's status history rows. */
    public function histories(): HasMany
    {
        return $this->hasMany(ApplicationStatusHistory::class);
    }

    /** Retrieve members associated with this application. */
    public function members(): HasMany
    {
        return $this->hasMany(ApplicationMember::class);
    }

    /** Retrieve placements associated with this application. */
    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class);
    }

    /**
     * Search application tracking and applicant identity in one grouped predicate.
     *
     * Match institution_name, tracking_code or any member's full_name,
     * student_number or email with SQL LIKE substring matching. LIKE wildcard
     * characters in the input retain their SQL meaning.
     *
     * @param Builder $query Application query to constrain.
     * @param string $search Text to wrap in SQL LIKE wildcards.
     * @return Builder The constrained application query.
     */
    public function scopeSearch(Builder $query, string $search): Builder
    {
        $pattern = "%{$search}%";

        return $query->where(/** Group institution, tracking code and member alternatives into one predicate. */ fn (Builder $group) => $group
            ->where('institution_name', 'like', $pattern)
            ->orWhere('tracking_code', 'like', $pattern)
            ->orWhereHas('members', /** Match any member identity field against the search pattern. */ fn (Builder $members) => $members
                ->where('full_name', 'like', $pattern)
                ->orWhere('student_number', 'like', $pattern)
                ->orWhere('email', 'like', $pattern)));
    }

    /** Retrieve the acceptance letter for this application. */
    public function acceptanceLetter(): HasOne
    {
        return $this->hasOne(AcceptanceLetter::class);
    }

    /** Retrieve the oldest placement associated with the application. */
    public function placement(): HasOne
    {
        return $this->hasOne(Placement::class)->oldestOfMany();
    }

    /** Filter by the requested status. */
    public function scopeStatus(Builder $query, ApplicationStatus $status): Builder
    {
        return $query->where('status', $status);
    }

    /** Keep applications awaiting verification. */
    public function scopeSubmitted(Builder $query): Builder
    {
        return $query->status(ApplicationStatus::SUBMITTED);
    }

    /** Keep accepted applications. */
    public function scopeAccepted(Builder $query): Builder
    {
        return $query->status(ApplicationStatus::ACCEPTED);
    }

    /** Keep rejected applications. */
    public function scopeRejected(Builder $query): Builder
    {
        return $query->status(ApplicationStatus::REJECTED);
    }
}
