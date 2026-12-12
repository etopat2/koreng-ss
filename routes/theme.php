<?php

declare(strict_types=1);

use App\Support\Brand\Contrast;
use App\Support\Settings\SettingStore;
use Illuminate\Support\Facades\Route;

Route::get('/theme.css', function (SettingStore $settings, Contrast $contrast) {
    $colors = config('kss.brand.colors');

    foreach ($colors as $name => $fallback) {
        if ($name === 'white') {
            continue;
        }

        $value = $settings->get('brand.colors.'.$name, $fallback);
        $colors[$name] = is_string($value) && preg_match('/^#[a-f0-9]{6}$/i', $value) === 1
            ? strtoupper($value)
            : $fallback;
    }

    $checks = [
        ['#FFFFFF', 'crimson', null, 'crimson'],
        ['#FFFFFF', 'crimson-700', null, 'crimson-700'],
        ['#FFFFFF', 'navy', null, 'navy'],
        ['#FFFFFF', 'navy-900', null, 'navy-900'],
        ['#FFFFFF', 'green', null, 'green'],
        ['sky-text', '#FFFFFF', 'sky-text', null],
        ['ink', '#FFFFFF', 'ink', null],
        ['slate', '#FFFFFF', 'slate', null],
        ['gold-text', 'gold-tint', 'gold-text', 'gold-tint'],
        ['ink', 'navy-100', 'ink', 'navy-100'],
        ['ink', 'green-tint', 'ink', 'green-tint'],
        ['ink', 'sky-tint', 'ink', 'sky-tint'],
        ['ink', 'mist', 'ink', 'mist'],
    ];

    foreach ($checks as [$foreground, $background, $foregroundFallback, $backgroundFallback]) {
        $foregroundColor = $colors[$foreground] ?? $foreground;
        $backgroundColor = $colors[$background] ?? $background;

        if ($contrast->passes($foregroundColor, $backgroundColor)) {
            continue;
        }

        if ($foregroundFallback !== null) {
            $colors[$foregroundFallback] = config('kss.brand.colors.'.$foregroundFallback);
            $foregroundColor = $colors[$foregroundFallback];
        }

        if (! $contrast->passes($foregroundColor, $backgroundColor) && $backgroundFallback !== null) {
            $colors[$backgroundFallback] = config('kss.brand.colors.'.$backgroundFallback);
        }
    }

    $rules = array_map(
        static fn (string $name, string $value): string => '    --kss-'.$name.': '.$value.';',
        array_keys($colors),
        array_values($colors),
    );

    return response(":root {\n".implode("\n", $rules)."\n}\n")
        ->header('Content-Type', 'text/css; charset=UTF-8')
        ->header('Cache-Control', 'no-cache, must-revalidate');
})->name('theme.css');
