<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use Illuminate\Database\Eloquent\Model;

class LeaveRequest extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'status' => ApprovalStatus::class,
    ];

    public function placement() {
        return $this->belongsTo(Placement::class);
    }

    public function processer() {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
