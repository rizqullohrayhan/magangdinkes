<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CertificateSequence extends Model
{
    protected $fillable = [
        'year',
        'last_number',
    ];
}
