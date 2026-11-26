<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SettingService
{
    public const CACHE_KEY = 'app_settings_map';

    /**
     * @return array<string, string|null>
     */
    public function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            return Setting::query()->pluck('value', 'name')->all();
        });
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        if (! array_key_exists($key, $all) || $all[$key] === null) {
            return $default;
        }

        return $all[$key];
    }

    public function getInt(string $key, int $default = 0): int
    {
        $value = $this->get($key);

        return $value === null || $value === '' ? $default : (int) $value;
    }

    public function getFloat(string $key, float $default = 0.0): float
    {
        $value = $this->get($key);

        return $value === null || $value === '' ? $default : (float) $value;
    }

    public function getBool(string $key, bool $default = false): bool
    {
        $value = $this->get($key);

        if ($value === null || $value === '') {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public function getString(string $key, string $default = ''): string
    {
        $value = $this->get($key);

        return $value === null ? $default : (string) $value;
    }

    /**
     * @param  array<int, string>  $default
     * @return array<int, string>
     */
    public function getArray(string $key, array $default = []): array
    {
        $value = $this->get($key);

        if ($value === null || $value === '') {
            return $default;
        }

        return array_values(array_filter(array_map('trim', explode(',', (string) $value)), fn (string $v) => $v !== ''));
    }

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

    /** @param array<string, mixed> $values */
    public function setMany(array $values): void
    {
        DB::transaction(function () use ($values): void {
            foreach ($values as $key => $value) {
                $this->set((string) $key, $value);
            }
        });
    }

    public function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
