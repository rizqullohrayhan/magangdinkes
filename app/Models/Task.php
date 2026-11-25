<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'priority' => Priority::class,
        'status' => TaskStatus::class,
    ];

    public function project() {
        return $this->belongsTo(Project::class);
    }

    public function assign() {
        return $this->belongsTo(Placement::class, 'assigned_to');
    }

    public function comments() {
        return $this->hasMany(TaskComment::class);
    }

    public function activities() {
        return $this->hasMany(ActivityLog::class);
    }
}
