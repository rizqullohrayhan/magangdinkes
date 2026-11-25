<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Certificate extends Model
{
    protected $guarded = ['id'];

    public const STATUS_REQUESTED = 'requested';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_ISSUED = 'issued';
    public const STATUS_REVOKED = 'revoked';

    public const STATUS_LABEL = [
        self::STATUS_REQUESTED => 'Diajukan',
        self::STATUS_APPROVED => 'Disetujui',
        self::STATUS_REJECTED => 'Ditolak',
        self::STATUS_ISSUED => 'Diterbitkan',
        self::STATUS_REVOKED => 'Dicabut',
    ];

    public function getStatusLabelAttribute():string {
        return self::STATUS_LABEL[$this->status] ?? $this->status;
    }


    public function placement() {
        return $this->belongsTo(Placement::class);
    }

    public function requester() {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver() {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
