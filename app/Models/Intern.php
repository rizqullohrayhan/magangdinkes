<?php

namespace App\Models;

use App\Enums\EducationLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Intern extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'education_level' => EducationLevel::class,
    ];

    public function user() {
        return $this->belongsTo(User::class);
    }

    public function institution() {
        return $this->belongsTo(Institution::class);
    }

    public function applications() {
        return $this->hasMany(Application::class);
    }

    public function placements() {
        return $this->hasMany(Placement::class);
    }
}
