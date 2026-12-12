@props(['variant' => 'horizontal', 'alt' => config('app.name'), 'class' => ''])

@php
    $files = [
        'crest' => 'koreng-crest.svg',
        'horizontal' => 'koreng-logo-horizontal.svg',
        'mark' => 'koreng-mark.svg',
    ];
    abort_unless(array_key_exists($variant, $files), 404);
    $defaultUrl = asset('brand/'.$files[$variant]);
    $source = app(\App\Support\Settings\SettingStore::class)->get('brand.logo.'.$variant, $defaultUrl);
@endphp

<img src="{{ $source }}" alt="{{ $alt }}" {{ $attributes->class($class) }}>
