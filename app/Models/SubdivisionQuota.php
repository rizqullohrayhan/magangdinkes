<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubdivisionQuota extends Model
{
    protected $guarded = ['id'];

    public function subdivision() {
        return $this->belongsTo(Subdivision::class);
    }
}
