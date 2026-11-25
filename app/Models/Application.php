<?php

namespace App\Models;

use App\Enums\EducationLevel;
use App\Enums\ApplicationStatus;
use App\Services\TrackingCodeGenerator;
use Illuminate\Database\Eloquent\Model;

class Application extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'education_level' => EducationLevel::class,
        'status' => ApplicationStatus::class,
        'verified_at' => 'datetime',
    ];

    protected static function booted() {
        static::creating(function ($application) {
            if (empty($application->tracking_code)) {
                $application->tracking_code = app(TrackingCodeGenerator::class)->generate();
            }
        });

        static::created(function ($application) {
            $application->histories()->create([
                'status' => $application->status,
                'rejection_reason' => $application->rejection_reason,
                'note' => 'Application created',
            ]);
        });
    }

    public function histories() {
        return $this->hasMany(ApplicationStatusHistory::class);
    }

    public function intern() {
        return $this->belongsTo(Intern::class);
    }

    public function institution() {
        return $this->belongsTo(Institution::class);
    }

    public function placement() {
        return $this->hasOne(Placement::class);
    }
}
