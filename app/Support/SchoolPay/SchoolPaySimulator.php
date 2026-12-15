<?php

declare(strict_types=1);

namespace App\Support\SchoolPay;

class SchoolPaySimulator implements PaymentGateway
{
    /** @return list<array<string, mixed>> */
    public function fetch(string $startDate, string $endDate): array
    {
        return [[
            'schoolpayReceiptNumber' => 'SIM-'.now()->format('Ymd').'-001',
            'studentCode' => 'SIM-STUDENT-001',
            'amount' => 25000,
            'currency' => 'UGX',
            'paymentDateAndTime' => now()->toIso8601String(),
            'transactionCompletionStatus' => 'COMPLETED',
        ]];
    }
}
