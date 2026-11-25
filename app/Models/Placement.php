<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Placement extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    public function application() {
        return $this->belongsTo(Application::class);
    }

    public function subdivision() {
        return $this->belongsTo(Subdivision::class);
    }

    public function intern() {
        return $this->belongsTo(Intern::class);
    }

    public function supervisor() {
        return $this->belongsTo(Supervisor::class);
    }

    public function attendanceLocation() {
        return $this->belongsTo(AttendanceLocation::class);
    }

    public function attendace() {
        return $this->hasMany(Attendance::class);
    }

    public function projects() {
        return $this->hasMany(ProjectMember::class);
    }

    public function tasks() {
        return $this->hasMany(Task::class, 'assigned_to');
    }

    public function activities() {
        return $this->hasMany(ActivityLog::class);
    }

    public function evaluations() {
        return $this->hasMany(Evaluation::class);
    }
}
