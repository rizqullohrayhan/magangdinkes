<?php

namespace App\Traits;

use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $model): void {
            app(AuditLogger::class)->log(
                action: 'created',
                tableName: $model->getTable(),
                recordId: is_numeric($model->getKey()) ? (int) $model->getKey() : null,
                oldValues: null,
                newValues: $model->getAttributes(),
            );
        });

        static::updated(function (Model $model): void {
            $changes = $model->getChanges();
            unset($changes['updated_at']);

            if ($changes === []) {
                return;
            }

            // SoftDeletes memicu updated(deleted_at) lalu deleted; hindari duplikasi log saat soft delete.
            if (array_keys($changes) === ['deleted_at'] && $changes['deleted_at'] !== null) {
                return;
            }

            $oldValues = [];
            foreach (array_keys($changes) as $key) {
                $oldValues[$key] = $model->getRawOriginal($key);
            }

            app(AuditLogger::class)->log(
                action: 'updated',
                tableName: $model->getTable(),
                recordId: is_numeric($model->getKey()) ? (int) $model->getKey() : null,
                oldValues: $oldValues,
                newValues: $changes,
            );
        });

        static::deleted(function (Model $model): void {
            app(AuditLogger::class)->log(
                action: 'deleted',
                tableName: $model->getTable(),
                recordId: is_numeric($model->getKey()) ? (int) $model->getKey() : null,
                oldValues: $model->getRawOriginal(),
                newValues: null,
            );
        });
    }
}
