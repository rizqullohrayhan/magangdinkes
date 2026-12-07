<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Stores versioned letter template metadata used by the SDMK acceptance letter workflow.
 *
 * @property string $path
 * @property string $original_name
 */
class LetterTemplateVersion extends Model
{
    use HasFactory;

    protected $fillable = ['path', 'original_name', 'unknown_placeholders', 'uploaded_by'];

    /** Define Eloquent casts for letter template version attributes. */
    protected function casts(): array
    {
        return ['unknown_placeholders' => 'array'];
    }
}
