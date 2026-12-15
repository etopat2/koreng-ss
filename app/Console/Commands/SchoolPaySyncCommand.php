<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Fees\Models\ProviderTransaction;
use App\Support\SchoolPay\PaymentGateway;
use App\Support\SchoolPay\SchoolPayGateway;
use App\Support\SchoolPay\SchoolPaySimulator;
use App\Support\Settings\SettingStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SchoolPaySyncCommand extends Command
{
    protected $signature = 'schoolpay:sync {--simulate : Stage non-production sample transactions}';

    protected $description = 'Fetch and stage SchoolPay provider transactions without posting to the fees ledger.';

    public function handle(SettingStore $settings, SchoolPayGateway $liveGateway, SchoolPaySimulator $simulator): int
    {
        if ($this->option('simulate')) {
            if (app()->environment('production')) {
                $this->error('Simulation is not available in production.');

                return self::FAILURE;
            }
            $gateway = $simulator;
        } elseif (! $settings->get('schoolpay.live_enabled', false)) {
            Log::info('SchoolPay sync skipped: live switch off.');
            $this->info('Skipped: SchoolPay live sync is off.');

            return self::SUCCESS;
        } else {
            $gateway = $liveGateway;
        }

        return $this->stage($gateway, (int) $settings->get('schoolpay.look_back_days', 7));
    }

    private function stage(PaymentGateway $gateway, int $lookBackDays): int
    {
        $endDate = now()->toDateString();
        $startDate = now()->subDays(min(31, max(1, $lookBackDays)) - 1)->toDateString();
        try {
            $transactions = $gateway->fetch($startDate, $endDate);
            foreach ($transactions as $transaction) {
                $receipt = (string) ($transaction['schoolpayReceiptNumber'] ?? '');
                if ($receipt === '') {
                    continue;
                }
                ProviderTransaction::query()->firstOrCreate(
                    ['provider' => 'schoolpay', 'provider_receipt_number' => $receipt],
                    [
                        'transaction_kind' => (string) ($transaction['transactionKind'] ?? 'regular'),
                        'student_code' => isset($transaction['studentPaymentCode']) ? (string) $transaction['studentPaymentCode'] : (isset($transaction['studentCode']) ? (string) $transaction['studentCode'] : null),
                        'amount_minor' => max(0, (int) round((float) ($transaction['amount'] ?? 0))),
                        'currency' => (string) ($transaction['currency'] ?? 'UGX'),
                        'provider_paid_at' => $transaction['paymentDateAndTime'] ?? null,
                        'completion_status' => isset($transaction['transactionCompletionStatus']) ? (string) $transaction['transactionCompletionStatus'] : null,
                        'state' => 'staged',
                        'provider_payload' => $transaction,
                    ],
                );
            }
        } catch (\Throwable $exception) {
            Log::warning('SchoolPay sync failed.', ['error' => $exception->getMessage()]);
            $this->error('SchoolPay sync failed. Check the integration settings and try again.');

            return self::FAILURE;
        }
        $this->info('Staged '.count($transactions).' provider transactions. No fees ledger entries were created.');

        return self::SUCCESS;
    }
}
