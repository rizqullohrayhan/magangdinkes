<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceLocation extends Model
{
    protected $guarded = ['id'];

    public function subdivision() {
        return $this->belongsTo(Subdivision::class);
    }

    public function placements() {
        return $this->hasMany(Placement::class);
    }
}
