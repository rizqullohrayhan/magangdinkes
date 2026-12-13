<?php

namespace App\Traits;

use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Connects Eloquent creation, update and deletion events to AuditLogger for models opting into
 * audit_logs.
 */
trait Auditable
{
    /**
     * Register model event listeners that log created snapshots, changed attributes and deleted snapshots
     * with the shared audit service. Skip updates containing only updated_at and avoid duplicate
     * soft-delete logging.
     *
     * @return void
     */
    public static function bootAuditable(): void
    {
        if (in_array(SoftDeletes::class, class_uses_recursive(static::class), true)) {
            static::restored(function (Model $model): void {
                app(AuditLogger::class)->log(
                    action: 'restored',
                    tableName: $model->getTable(),
                    recordId: (int) $model->getKey(),
                    oldValues: $model->auditRestoreOriginal,
                    newValues: $model->getAttributes(),
                );
            });
        }
        static::created(/** Write a created audit snapshot for the inserted model. */ function (Model $model): void {
            app(AuditLogger::class)->log(
                action: 'created',
                tableName: $model->getTable(),
                recordId: is_numeric($model->getKey()) ? (int) $model->getKey() : null,
                oldValues: null,
                newValues: $model->getAttributes(),
            );
        });

        static::updated(/** Write only changed attributes while avoiding duplicate soft-delete audits. */ function (Model $model): void {
            $changes = $model->getChanges();
            unset($changes['updated_at']);

            if (array_key_exists('deleted_at', $changes) && $changes['deleted_at'] === null
                && $model->getRawOriginal('deleted_at') !== null) {
                $model->auditRestoreOriginal = $model->getRawOriginal();

                return;
            }

            if ($changes === []) {
                return;
            }

            // SoftDeletes also fires deleted, which records the soft-delete snapshot.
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

        static::deleted(/** Write the final attribute snapshot for the deleted model. */ function (Model $model): void {
            app(AuditLogger::class)->log(
                action: 'deleted',
                tableName: $model->getTable(),
                recordId: is_numeric($model->getKey()) ? (int) $model->getKey() : null,
                oldValues: $model->getRawOriginal(),
                newValues: null,
            );
        });
    }

    /** @var array<string, mixed> Snapshot captured before Eloquent synchronizes restored attributes. */
    private array $auditRestoreOriginal = [];
}
