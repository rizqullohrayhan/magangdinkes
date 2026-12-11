<?php

namespace App\Models;

use App\Enums\FinalReportProductType;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Stores file or link deliverables attached to a placement for the intern and assigned supervisor.
 *
 * @property int $placement_id
 * @property \App\Enums\FinalReportProductType $type
 */
class FinalReportProduct extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['placement_id', 'title', 'description', 'type', 'file_path', 'original_name', 'mime', 'size', 'url', 'sort_order'];

    /** Define Eloquent casts for final report product attributes. */
    protected function casts(): array
    {
        return ['type' => FinalReportProductType::class, 'size' => 'integer', 'sort_order' => 'integer'];
    }

    /**
     * Identify a PDF file from the MIME type recorded when validating the upload.
     *
     * @return bool Whether the file can be shown in the PDF viewer.
     */
    public function isPdf(): bool
    {
        return $this->type === FinalReportProductType::FILE && $this->mime === 'application/pdf';
    }

    /** Retrieve the placement associated with this final report product. */
    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }
}
