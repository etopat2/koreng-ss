<?php

declare(strict_types=1);

use App\Domain\Settings\Models\Setting;
use Database\Seeders\SchoolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('returns brand variables with defaults when no theme settings exist', function (): void {
    $response = $this->get('/theme.css');

    $response->assertOk();
    $response->assertHeader('content-type', 'text/css; charset=UTF-8');
    $response->assertSee('--kss-crimson: #C8203F;', false);
    $response->assertSee('--kss-mist: #F4F7FA;', false);
});

it('uses a valid saved brand color and ignores invalid CSS values', function (): void {
    $this->seed(SchoolSeeder::class);
    Setting::query()->create([
        'group' => 'brand',
        'key' => 'colors.crimson',
        'value' => '#112233',
    ]);
    Setting::query()->create([
        'group' => 'brand',
        'key' => 'colors.navy',
        'value' => '#EEEEEE',
    ]);
    Setting::query()->create([
        'group' => 'brand',
        'key' => 'colors.sky-text',
        'value' => 'red; body { display:none }',
    ]);

    $response = $this->get('/theme.css');

    $response->assertOk();
    $response->assertSee('--kss-crimson: #112233;', false);
    $response->assertSee('--kss-navy: #23405F;', false);
    $response->assertSee('--kss-sky-text: #1F6F9F;', false);
    $response->assertDontSee('display:none', false);
});

it('shows the local brand preview', function (): void {
    $this->get('/_brand')->assertOk()->assertSee('Palette and contrast')->assertSee('Logo variants');
});
