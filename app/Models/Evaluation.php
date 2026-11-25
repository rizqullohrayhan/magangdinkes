<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Evaluation extends Model
{
    public $guarded = ['id'];

    public function placement() {
        return $this->belongsTo(Placement::class);
    }

    public function evaluator() {
        return $this->belongsTo(User::class, 'evaluated_by');
    }

    public function locker() {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public function details() {
        return $this->hasMany(EvaluationDetail::class);
    }
}
