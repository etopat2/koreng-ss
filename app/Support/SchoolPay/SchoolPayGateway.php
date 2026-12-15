<?php

declare(strict_types=1);

namespace App\Support\SchoolPay;

use App\Support\Settings\SettingStore;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SchoolPayGateway implements PaymentGateway
{
    public function __construct(private readonly SettingStore $settings) {}

    /** @return list<array<string, mixed>> */
    public function fetch(string $startDate, string $endDate): array
    {
        $start = new \DateTimeImmutable($startDate);
        $end = new \DateTimeImmutable($endDate);
        if ($end < $start || $start->diff($end)->days > 30) {
            throw new RuntimeException('Choose a SchoolPay date range of 31 days or less.');
        }
        $schoolCode = (string) $this->settings->get('schoolpay.school_code', '');
        $password = (string) $this->settings->get('schoolpay.api_password', '');
        if ($schoolCode === '' || $password === '') {
            throw new RuntimeException('Add the SchoolPay school code and API password first.');
        }
        $baseUrl = rtrim((string) $this->settings->get('schoolpay.base_url', 'https://schoolpay.co.ug'), '/');
        $host = parse_url($baseUrl, PHP_URL_HOST);
        if (app()->environment('production') && (parse_url($baseUrl, PHP_URL_SCHEME) !== 'https' || ! is_string($host) || ($host !== 'schoolpay.co.ug' && ! str_ends_with($host, '.schoolpay.co.ug')))) {
            throw new RuntimeException('In production, the SchoolPay connection must use the verified schoolpay.co.ug address.');
        }
        $from = $start->format('Y-m-d');
        $to = $end->format('Y-m-d');
        $hash = strtoupper(md5($schoolCode.$from.$password));
        $url = $baseUrl.'/paymentapi/AndroidRS/SchoolRangeTransactions/'.rawurlencode($schoolCode).'/'.rawurlencode($from).'/'.rawurlencode($to).'/'.$hash;
        $response = Http::timeout(15)->retry(2, 300)->acceptJson()->get($url);
        if (! $response->successful()) {
            throw new RuntimeException('SchoolPay did not return a successful response.');
        }
        $data = $response->json();
        if (! is_array($data) || (string) data_get($data, 'returnCode') !== '0') {
            throw new RuntimeException('SchoolPay returned an unrecognised response.');
        }
        $transactions = data_get($data, 'transactions', []);
        $supplementary = data_get($data, 'supplementaryFeePayments', []);
        if (! is_array($transactions) || ! is_array($supplementary)) {
            throw new RuntimeException('SchoolPay transaction lists were not valid.');
        }
        $transactions = array_map(fn (array $transaction): array => [...$transaction, 'transactionKind' => 'regular'], array_values(array_filter($transactions, 'is_array')));
        $supplementary = array_map(fn (array $transaction): array => [...$transaction, 'transactionKind' => 'supplementary'], array_values(array_filter($supplementary, 'is_array')));

        return [...$transactions, ...$supplementary];
    }
}
