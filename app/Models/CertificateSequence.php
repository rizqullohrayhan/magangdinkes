<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Maps the retained certificate_sequences table by year and exposes its last_number value.
 *
 * @property int $year
 * @property int $last_number
 */
class CertificateSequence extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'year';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'year',
        'last_number',
    ];

    /** Define Eloquent casts for certificate sequence attributes. */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'last_number' => 'integer',
        ];
    }
}
