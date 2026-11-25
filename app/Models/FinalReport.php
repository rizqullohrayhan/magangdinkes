<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinalReport extends Model
{
    protected $guarded = ['id'];

    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_REVISION = 'revision';
    public const STATUS_APPROVED = 'approved';

    public const STATUS_LABEL = [
        self::STATUS_SUBMITTED => 'Diajukan',
        self::STATUS_REVISION => 'Perlu revisi',
        self::STATUS_APPROVED => 'Diterima',
    ];

    public function getStatusLabelAttribute():string {
        return self::STATUS_LABEL[$this->status] ?? $this->status;
    }

    public function placement() {
        return $this->belongsTo(Placement::class);
    }

    public function reviewer() {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
