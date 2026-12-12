<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Settings\Models\Setting;
use App\Models\School;
use App\Support\Settings\SettingRegistry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::current();
        if (! $school) {
            return;
        }

        foreach (app(SettingRegistry::class)->all() as $key => $definition) {
            if (app(SettingRegistry::class)->canonicalKey($key) !== $key) {
                continue;
            }
            [$group, $name] = explode('.', $key, 2);
            $value = $definition->sensitive ? Crypt::encryptString((string) $definition->default) : $definition->default;
            Setting::withoutGlobalScopes()->firstOrCreate(
                ['school_id' => $school->id, 'group' => $group, 'key' => $name],
                ['value' => $value, 'version' => 1],
            );
        }
    }
}
