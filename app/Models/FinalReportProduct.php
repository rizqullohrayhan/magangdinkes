<?php

namespace App\Models;

use App\Enums\FinalReportProductType;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinalReportProduct extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['placement_id', 'title', 'description', 'type', 'file_path', 'original_name', 'mime', 'size', 'url', 'sort_order'];

    protected function casts(): array
    {
        return ['type' => FinalReportProductType::class, 'size' => 'integer', 'sort_order' => 'integer'];
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }
}
