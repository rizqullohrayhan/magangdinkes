<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Institution extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    public function interns() {
        return $this->hasMany(Intern::class);
    }

    public function applications() {
        return $this->hasMany(Application::class);
    }
}
