<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CertificateDraftRequest extends Model
{
    protected $fillable = ['placement_id', 'actor_id', 'error'];
}
