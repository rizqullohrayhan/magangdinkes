<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\SettingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

/** Provision email limits independently of existing workflow configuration. */
class EmailChangeSettingSeeder extends Seeder
{
    /** Preserve operator overrides and refresh the shared settings cache. */
    public function run(): void
    {
        foreach ([
            'email_change_cooldown_hours' => ['24', 'Jeda perubahan email (jam)'],
            'email_change_token_minutes' => ['60', 'Masa berlaku tautan email (menit)'],
            'email_change_revert_days' => ['7', 'Batas pemulihan email (hari)'],
        ] as $name => [$value, $description]) {
            Setting::firstOrCreate(['name' => $name], compact('value', 'description'));
        }

        Cache::forget(SettingService::CACHE_KEY);
    }
}
