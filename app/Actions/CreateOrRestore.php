<?php

namespace App\Actions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

/** Creates master records or restores a single archived natural-key match atomically. */
class CreateOrRestore
{
    /**
     * Lock matching rows and retry once after a concurrent insert.
     *
     * @param class-string<Model> $model Recoverable master model.
     * @param array<string, mixed> $attributes Validated input.
     * @return array{model: Model, restored: bool}
     * @throws ValidationException If an active match or conflicting archived matches exist.
     */
    public function handle(string $model, array $attributes): array
    {
        $instance = new $model;

        for ($attempt = 0; ; $attempt++) {
            try {
                return $instance->getConnection()->transaction(function () use ($instance, $attributes): array {
                    $matches = $this->matching($instance, $attributes)->lockForUpdate()->get();

                    if ($matches->count() > 1 || ($matches->isNotEmpty() && ! $matches->first()->trashed())) {
                        throw $this->duplicate($instance, $attributes);
                    }

                    if ($record = $matches->first()) {
                        $record->fill($attributes + $record::restoreDefaults())->restore();

                        return ['model' => $record, 'restored' => true];
                    }

                    return ['model' => $instance->newQuery()->create($attributes), 'restored' => false];
                }, 2);
            } catch (UniqueConstraintViolationException) {
                if ($attempt === 1) {
                    throw $this->duplicate($instance, $attributes);
                }
            }
        }
    }

    /**
     * Match any complete non-null key, including archived rows.
     *
     * @param array<string, mixed> $attributes Attributes to match.
     * @return Builder<Model>
     */
    public function matching(Model $model, array $attributes): Builder
    {
        return $model->newQuery()->withTrashed()->where(function (Builder $query) use ($model, $attributes): void {
            $query->whereRaw('1 = 0');

            foreach ($model::uniqueKeys() as $key) {
                $values = array_intersect_key($attributes, array_flip($key));
                if (count($values) === count($key) && ! in_array(null, $values, true)) {
                    $query->orWhere(function (Builder $candidate) use ($values): void {
                        foreach ($values as $column => $value) {
                            $candidate->where($column, $value instanceof \BackedEnum ? $value->value : $value);
                        }
                    });
                }
            }
        });
    }

    /** @return ValidationException Localized duplicate feedback on a supplied key field. */
    public function duplicate(Model $model, array $attributes): ValidationException
    {
        $fields = array_intersect(array_merge(...$model::uniqueKeys()), array_keys(array_filter($attributes, fn ($value) => $value !== null)));

        return ValidationException::withMessages([(reset($fields) ?: 'record') => 'Nilai ini sudah dipakai.']);
    }
}
