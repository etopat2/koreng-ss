<?php

declare(strict_types=1);

use App\Support\Money\Currency;

test('formats whole Ugandan shillings without decimal places', function () {
    expect(Currency::formatUgx(150000))->toBe('UGX 150,000')
        ->and(Currency::formatUgx(0))->toBe('UGX 0');
});
