<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subdivision extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    public function division() {
        return $this->belongsTo(Division::class);
    }

    public function quotas() {
        return $this->hasMany(SubdivisionQuota::class);
    }

    public function attendanceLocations() {
        return $this->hasMany(AttendanceLocation::class);
    }

    public function supervisors() {
        return $this->hasMany(Supervisor::class);
    }

    public function placements() {
        return $this->hasMany(Placement::class);
    }

    public function projects() {
        return $this->hasMany(Project::class);
    }
}
