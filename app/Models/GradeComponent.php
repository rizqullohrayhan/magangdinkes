<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeComponent extends Model
{
    protected $guarded = ['id'];

    public function evaluations() {
        return $this->hasMany(EvaluationDetail::class);
    }
}
