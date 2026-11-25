<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use Illuminate\Database\Eloquent\Model;

class AttendanceCorrection extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'status' => ApprovalStatus::class,
    ];

    public function attendance() {
        return $this->belongsTo(Attendance::class);
    }

    public function processer() {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
