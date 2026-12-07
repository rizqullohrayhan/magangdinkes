<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Enums\EducationLevel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Stores each applicant's identity and decision under an application, with the resulting intern and placement links.
 *
 * @property int $application_id
 * @property bool $is_leader
 * @property \App\Enums\ApplicationStatus $status
 */
class ApplicationMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'application_id', 'full_name', 'student_number', 'email', 'phone', 'major', 'education_level',
        'is_leader', 'status', 'rejection_reason', 'intern_id',
    ];

    /** Define Eloquent casts for application member attributes. */
    protected function casts(): array
    {
        return [
            'education_level' => EducationLevel::class,
            'status' => ApplicationStatus::class,
            'is_leader' => 'boolean',
        ];
    }

    /** Retrieve the application associated with this application member. */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    /** Retrieve the intern associated with this application member. */
    public function intern(): BelongsTo
    {
        return $this->belongsTo(Intern::class);
    }

    /** Retrieve the placement associated with this application_member. */
    public function placement(): HasOne
    {
        return $this->hasOne(Placement::class);
    }
}
