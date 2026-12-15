<?php

declare(strict_types=1);

namespace App\Support\SchoolPay;

interface PaymentGateway
{
    /** @return list<array<string, mixed>> */
    public function fetch(string $startDate, string $endDate): array;
}
