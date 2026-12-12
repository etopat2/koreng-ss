<?php

declare(strict_types=1);

use App\Support\Settings\SettingStore;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return app(SettingStore::class)->get($key, $default);
    }
}
