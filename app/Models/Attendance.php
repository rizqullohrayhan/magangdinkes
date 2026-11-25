<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\AttendaceStatus;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'status' => AttendaceStatus::class,
        'approval_status' => ApprovalStatus::class,
    ];

    public function placement() {
        return $this->belongsTo(Placement::class);
    }

    public function approver() {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function correction() {
        return $this->hasMany(AttendanceCorrection::class);
    }
}
