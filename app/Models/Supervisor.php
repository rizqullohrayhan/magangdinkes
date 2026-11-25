<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supervisor extends Model
{
    use SoftDeletes;
    protected $guarded = ['id'];

    public function subdivision() {
        return $this->belongsTo(Subdivision::class);
    }

    public function user() {
        return $this->belongsTo(User::class);
    }

    public function placements() {
        return $this->hasMany(Placement::class);
    }
}
