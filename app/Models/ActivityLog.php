<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $guarded = ['id'];

    public function placement() {
        return $this->belongsTo(Placement::class);
    }

    public function task() {
        return $this->belongsTo(Task::class);
    }
}
