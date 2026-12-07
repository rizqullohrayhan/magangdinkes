<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Reads and writes named settings for SDMK and runtime workflows, sharing one cached settings map. */
class SettingService
{
    public const CACHE_KEY = 'app_settings_map';

    /**
     * Read the settings map from the cache or populate it indefinitely from the database.
     *
     * @return array<string, string|null>
     */
    public function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, /** Populate the cached map from stored names and values. */ function (): array {
            return Setting::query()->pluck('value', 'name')->all();
        });
    }

    /**
     * Read a setting by name, using the caller's fallback for a missing or null value.
     *
     * @param string $key The setting name or attribute name used for lookup.
     * @param mixed $default Fallback returned when the setting does not supply a value.
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        if (! array_key_exists($key, $all) || $all[$key] === null) {
            return $default;
        }

        return $all[$key];
    }

    /**
     * Cast a stored value to an integer or return the fallback for null or empty text.
     *
     * @param string $key The setting name or attribute name used for lookup.
     * @param int $default Fallback returned when the setting does not supply a value.
     * @return int
     */
    public function getInt(string $key, int $default = 0): int
    {
        $value = $this->get($key);

        return $value === null || $value === '' ? $default : (int) $value;
    }

    /**
     * Cast a stored value to a float or return the fallback for null or empty text.
     *
     * @param string $key The setting name or attribute name used for lookup.
     * @param float $default Fallback returned when the setting does not supply a value.
     * @return float
     */
    public function getFloat(string $key, float $default = 0.0): float
    {
        $value = $this->get($key);

        return $value === null || $value === '' ? $default : (float) $value;
    }

    /**
     * Interpret a nonempty value using PHP's boolean filter, otherwise return the fallback.
     *
     * @param string $key The setting name or attribute name used for lookup.
     * @param bool $default Fallback returned when the setting does not supply a value.
     * @return bool
     */
    public function getBool(string $key, bool $default = false): bool
    {
        $value = $this->get($key);

        if ($value === null || $value === '') {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Return a string value or the fallback for null, preserving an explicitly empty string.
     *
     * @param string $key The setting name or attribute name used for lookup.
     * @param string $default Fallback returned when the setting does not supply a value.
     * @return string
     */
    public function getString(string $key, string $default = ''): string
    {
        $value = $this->get($key);

        return $value === null ? $default : (string) $value;
    }

    /**
     * Split comma-delimited text, trim entries and discard empty ones. Return the fallback for null or
     * empty text.
     *
     * @param string $key The setting name or attribute name used for lookup.
     * @param array<int, string> $default Fallback returned when the setting does not supply a value.
     * @return array<int, string>
     */
    public function getArray(string $key, array $default = []): array
    {
        $value = $this->get($key);

        if ($value === null || $value === '') {
            return $default;
        }

        return array_values(array_filter(array_map('trim', explode(',', (string) $value)), /** Drop empty items after trimming the comma-separated setting. */ fn (string $v) => $v !== ''));
    }

    /**
     * Encode booleans and comma-delimited arrays for storage, then update or create the setting and clear
     * the shared cache. Preserve an existing description if none is supplied.
     *
     * @param string $key The setting name or attribute name used for lookup.
     * @param mixed $value Value serialized to text, comma-delimited text, 1/0 or null.
     * @param string|null $description Optional human-readable description for the setting.
     * @return Setting
     */
    public function set(string $key, mixed $value, ?string $description = null): Setting
    {
        $storedValue = match (true) {
            is_bool($value) => $value ? '1' : '0',
            is_array($value) => implode(',', $value),
            $value === null => null,
            default => (string) $value,
        };

        $existing = Setting::query()->where('name', $key)->first();

        if ($existing !== null) {
            $payload = ['value' => $storedValue];
            if ($description !== null) {
                $payload['description'] = $description;
            }
            $existing->update($payload);
            $setting = $existing;
        } else {
            $setting = Setting::query()->create([
                'name' => $key,
                'value' => $storedValue,
                'description' => $description,
            ]);
        }

        $this->flushCache();

        return $setting;
    }

    /**
     * Write all supplied settings in one database transaction. Each individual set invalidates the shared
     * cache.
     *
     * @param array<string, mixed> $values Name-to-value map supplied by the caller.
     * @return void
     */
    public function setMany(array $values): void
    {
        DB::transaction(/** Write all supplied settings in one database transaction. */ function () use ($values): void {
            foreach ($values as $key => $value) {
                $this->set((string) $key, $value);
            }
        });
    }

    /**
     * Remove the shared settings map from the cache.
     *
     * @return void
     */
    public function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
