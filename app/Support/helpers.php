<?php

use App\Services\SettingService;

if (! function_exists('setting')) {
    /**
     * Read a named setting through SettingService so consumers share its cache.
     *
     * A cache miss loads the settings map from the database and caches it.
     *
     * @param string $key Settings name to look up.
     * @param mixed $default Fallback for missing or null values.
     * @return mixed The configured value or supplied fallback.
     */
    function setting(string $key, mixed $default = null): mixed
    {
        return app(SettingService::class)->get($key, $default);
    }
}
