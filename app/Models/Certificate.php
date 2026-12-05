<?php

namespace App\Models;

use App\Enums\CertificateStatus;
use App\Traits\Auditable;
use Database\Factories\CertificateFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certificate extends Model
{
    /** @use HasFactory<CertificateFactory> */
    use Auditable, HasFactory;

    protected $fillable = [
        'placement_id',
        'number',
        'verification_code',
        'printed_name',
        'status',
        'requested_by',
        'requested_at',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'issued_at',
        'revoked_at',
        'revocation_reason',
        'file_path',
        'draft_path',
        'issue_date',
        'issued_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => CertificateStatus::class,
            'requested_at' => 'datetime',
            'approved_at' => 'datetime',
            'issued_at' => 'datetime',
            'issue_date' => 'date',
            'revoked_at' => 'datetime',
        ];
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopeStatus(Builder $query, CertificateStatus $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeIssued(Builder $query): Builder
    {
        return $query->status(CertificateStatus::ISSUED);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
