<?php

namespace App\Services;

use App\Models\AuditLog;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Support\Str;

/**
 * Persists audit_logs from domain workflows and Auditable model events with actor and available HTTP
 * request metadata.
 */
class AuditLogger
{
    /**
     * Create an audit log row with sanitized snapshots, actor or authenticated user, raw request IP and
     * user agent limited to 255 characters.
     *
     * @param string $action Audit event name that describes the operation.
     * @param string $tableName Database table affected by the audit event.
     * @param int|null $recordId Affected model ID or null for a summary event.
     * @param array<string, mixed>|null $oldValues Optional pre-change attributes to sanitize and record.
     * @param array<string, mixed>|null $newValues Optional post-change attributes to sanitize and record.
     * @param int|null $userId Explicit actor ID, otherwise the authenticated user is used.
     * @return AuditLog
     */
    public function log(
        string $action,
        string $tableName,
        ?int $recordId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null,
    ): AuditLog {
        $request = app()->bound('request') ? request() : null;

        return AuditLog::query()->create([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'table_name' => $tableName,
            'record_id' => $recordId,
            'old_values' => $oldValues !== null ? $this->sanitize($oldValues) : null,
            'new_values' => $newValues !== null ? $this->sanitize($newValues) : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent() ? Str::limit((string) $request->userAgent(), 255, '') : null,
        ]);
    }

    /**
     * Mask recognized top-level credential keys, flatten backed enums to their stored values and format
     * date objects as ISO 8601. Nested values are left as supplied.
     *
     * @param array<string, mixed> $values Name-to-value map supplied by the caller.
     * @return array<string, mixed>
     */
    public function sanitize(array $values): array
    {
        $sanitized = [];

        foreach ($values as $key => $value) {
            if ($this->isSensitiveKey((string) $key)) {
                $sanitized[$key] = $value === null ? null : '***';

                continue;
            }

            if ($value instanceof BackedEnum) {
                $sanitized[$key] = $value->value;
            } elseif ($value instanceof DateTimeInterface) {
                $sanitized[$key] = $value->format('c');
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }

    /**
     * Recognize password, remember_token and keys starting with two_factor_ for masking.
     *
     * @param string $key The setting name or attribute name used for lookup.
     * @return bool
     */
    private function isSensitiveKey(string $key): bool
    {
        return in_array($key, ['password', 'remember_token'], true)
            || str_starts_with($key, 'two_factor_');
    }
}
