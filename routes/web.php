<?php

declare(strict_types=1);

use App\Support\Brand\Contrast;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->view('public.home')->header('X-Koreng-Home', 'ready');
});

Route::get('/password/reset/{token}', fn (string $token) => view('identity.password-reset', [
    'token' => $token,
    'email' => request()->query('email', ''),
]))->name('password.reset');

require __DIR__.'/theme.php';

Route::get('/_brand', function () {
    abort_unless(app()->environment(['local', 'testing']), 404);

    $colors = config('kss.brand.colors');
    $contrast = app(Contrast::class);
    $swatches = [];

    foreach ($colors as $name => $hex) {
        $swatches[] = [
            'name' => $name,
            'hex' => $hex,
            'white_ratio' => $contrast->ratio($hex, '#FFFFFF'),
        ];
    }

    return view('public.brand', ['swatches' => $swatches]);
})->name('brand.preview');

require __DIR__.'/styleguide.php';
