<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Track token digests, live reservations and completed account transitions. */
class EmailChangeRequest extends Model
{
    protected $guarded = [];

    protected $hidden = ['confirm_token_hash', 'cancel_token_hash'];

    protected $casts = ['expires_at' => 'datetime', 'confirmed_at' => 'datetime', 'reverted_at' => 'datetime', 'cancelled_at' => 'datetime'];

    /**
     * Only actionable, unexpired reservations.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->whereNotNull('reserved_email')->where('expires_at', '>', now());
    }
}
