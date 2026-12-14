<?php

namespace App\Models;

use App\Enums\CertificateStatus;
use App\Traits\Auditable;
use Database\Factories\CertificateFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stores certificate drafts, issuance details and revocation state for a placement. Used by SDMK issuance, intern downloads and public verification.
 *
 * @property int $placement_id
 * @property \App\Enums\CertificateStatus $status
 */
class Certificate extends Model
{
    /** @use HasFactory<CertificateFactory> */
    use Auditable, HasFactory, \Illuminate\Database\Eloquent\SoftDeletes;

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

    /** Define Eloquent casts for certificate attributes. */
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

    /** Retrieve the placement associated with this certificate. */
    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }

    /** Retrieve the user referenced by requested_by. */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** Retrieve the user referenced by approved_by. */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** Filter by the requested status. */
    public function scopeStatus(Builder $query, CertificateStatus $status): Builder
    {
        return $query->where('status', $status);
    }

    /** Keep issued certificates. */
    public function scopeIssued(Builder $query): Builder
    {
        return $query->status(CertificateStatus::ISSUED);
    }

    /** Retrieve the user referenced by issued_by. */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
