<?php

declare(strict_types=1);

namespace App\Support\Money;

final class Currency
{
    public static function formatUgx(int $amount): string
    {
        return 'UGX '.number_format($amount);
    }
}
