<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Tracks placement-level certificate draft work, the initiating actor and any error reported by the draft job.
 *
 * @property int $placement_id
 * @property int $actor_id
 * @property string|null $error
 */
class CertificateDraftRequest extends Model
{
    protected $fillable = ['placement_id', 'actor_id', 'error'];
}
