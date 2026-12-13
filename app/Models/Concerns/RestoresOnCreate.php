<?php

namespace App\Models\Concerns;

/** Declares natural keys and defaults for recoverable master records. */
trait RestoresOnCreate
{
    /** @return list<non-empty-list<string>> Natural keys used to identify archived rows. */
    abstract public static function uniqueKeys(): array;

    /** @return array<string, mixed> Defaults applied when the caller omits an attribute. */
    public static function restoreDefaults(): array
    {
        return [];
    }
}
