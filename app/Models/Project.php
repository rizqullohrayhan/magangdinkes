<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'status' => ProjectStatus::class,
    ];

    public function subdivision() {
        return $this->belongsTo(Subdivision::class);
    }

    public function creator() {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members() {
        return $this->hasMany(ProjectMember::class);
    }

    public function tasks() {
        return $this->hasMany(Task::class);
    }
}
