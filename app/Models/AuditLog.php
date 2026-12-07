<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stores actor and change metadata for records audited through Auditable.
 *
 * @property string $table_name
 * @property string $action
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'action',
        'table_name',
        'record_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    /** Define Eloquent casts for audit log attributes. */
    protected function casts(): array
    {
        return [
            'record_id' => 'integer',
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** Retrieve the user associated with this audit log. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Keep audit entries matching table_name. */
    public function scopeForTable(Builder $query, string $tableName): Builder
    {
        return $query->where('table_name', $tableName);
    }

    /** Keep audit entries matching action. */
    public function scopeByAction(Builder $query, string $action): Builder
    {
        return $query->where('action', $action);
    }
}
