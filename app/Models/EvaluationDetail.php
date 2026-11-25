<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EvaluationDetail extends Model
{
    protected $guarded = ['id'];

    public function evaluation() {
        return $this->belongsTo(Evaluation::class);
    }

    public function gradeComponent() {
        return $this->belongsTo(GradeComponent::class);
    }
}
