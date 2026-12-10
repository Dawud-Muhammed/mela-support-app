<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        foreach (SiteSetting::defaults() as $key => $value) {
            SiteSetting::firstOrCreate(
                ['key' => $key],
                ['value' => (string) $value, 'group' => 'cms'],
            );
        }

        SiteSetting::clearCache();
    }
}
