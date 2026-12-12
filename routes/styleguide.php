<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::get('/portal/_styleguide', function () {
    abort_unless(app()->environment(['local', 'testing']), 404);

    return view('portal.styleguide');
})
    ->middleware('web')
    ->name('portal.styleguide');
