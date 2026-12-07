<?php

namespace App\Models;

use App\Enums\LetterStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stores acceptance letter drafts and issued artifacts for SDMK and accepted application_members.
 *
 * @property int $application_id
 * @property \App\Enums\LetterStatus $status
 */
class AcceptanceLetter extends Model
{
    use HasFactory;

    protected $fillable = [
        'application_id', 'status', 'number', 'letter_date', 'draft_path', 'final_path', 'is_draft_stale',
        'template_version', 'generated_at', 'generated_by', 'issued_by', 'issued_at',
    ];

    /** Define Eloquent casts for acceptance letter attributes. */
    protected function casts(): array
    {
        return [
            'status' => LetterStatus::class,
            'letter_date' => 'date',
            'is_draft_stale' => 'boolean',
            'generated_at' => 'datetime',
            'issued_at' => 'datetime',
        ];
    }

    /** Retrieve the application associated with this acceptance letter. */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
