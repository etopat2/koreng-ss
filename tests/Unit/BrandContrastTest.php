<?php

declare(strict_types=1);

use App\Support\Brand\Contrast;
use InvalidArgumentException;

it('calculates the WCAG contrast ratio for black and white', function (): void {
    expect((new Contrast)->ratio('#000000', '#FFFFFF'))->toBe(21.0);
});

it('passes the text-safe brand color pairs at AA normal text contrast', function (): void {
    $contrast = new Contrast;

    foreach (['#C8203F', '#23405F', '#1E7A3C', '#1F6F9F', '#14202B', '#5B6B7A'] as $foreground) {
        expect($contrast->passes($foreground, '#FFFFFF'))->toBeTrue();
    }

    foreach (['#C8203F', '#A91834', '#23405F', '#15293F', '#1E7A3C'] as $background) {
        expect($contrast->passes('#FFFFFF', $background))->toBeTrue();
    }

    foreach (['#E3EAF2', '#E3F4E9', '#E6F2F9', '#FEF3D6', '#F4F7FA'] as $background) {
        expect($contrast->passes('#14202B', $background))->toBeTrue();
    }

    expect($contrast->passes('#7A5300', '#FEF3D6'))->toBeTrue();
});

it('rejects malformed colors', function (): void {
    expect(fn () => (new Contrast)->ratio('red', '#FFFFFF'))
        ->toThrow(InvalidArgumentException::class);
});
