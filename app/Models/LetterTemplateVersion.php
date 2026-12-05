<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LetterTemplateVersion extends Model
{
    use HasFactory;

    protected $fillable = ['path', 'original_name', 'unknown_placeholders', 'uploaded_by'];

    protected function casts(): array
    {
        return ['unknown_placeholders' => 'array'];
    }
}
