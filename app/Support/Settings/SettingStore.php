<?php

declare(strict_types=1);

namespace App\Support\Settings;

use App\Domain\Settings\Models\Setting;
use Illuminate\Support\Facades\Schema;

class SettingStore
{
    public function get(string $key, mixed $default = null): mixed
    {
        if (! Schema::hasTable('settings')) {
            return $default;
        }

        [$group, $name] = array_pad(explode('.', $key, 2), 2, '');
        $setting = Setting::query()
            ->where('group', $group)
            ->where('key', $name)
            ->whereNull('school_id')
            ->first()?->value;

        return $setting ?? $default;
    }
}
