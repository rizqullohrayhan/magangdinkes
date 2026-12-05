<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Enums\EducationLevel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ApplicationMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'application_id', 'full_name', 'student_number', 'email', 'phone', 'major', 'education_level',
        'is_leader', 'status', 'rejection_reason', 'intern_id',
    ];

    protected function casts(): array
    {
        return [
            'education_level' => EducationLevel::class,
            'status' => ApplicationStatus::class,
            'is_leader' => 'boolean',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function intern(): BelongsTo
    {
        return $this->belongsTo(Intern::class);
    }

    public function placement(): HasOne
    {
        return $this->hasOne(Placement::class);
    }
}
