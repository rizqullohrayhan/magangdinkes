<?php

namespace App\Models;

use App\Enums\LetterStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcceptanceLetter extends Model
{
    use HasFactory;

    protected $fillable = [
        'application_id', 'status', 'number', 'letter_date', 'draft_path', 'final_path', 'is_draft_stale',
        'template_version', 'generated_at', 'generated_by', 'issued_by', 'issued_at',
    ];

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

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
