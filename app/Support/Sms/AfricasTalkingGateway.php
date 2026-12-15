<?php

declare(strict_types=1);

namespace App\Support\Sms;

use App\Support\Settings\SettingStore;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AfricasTalkingGateway implements SmsGateway
{
    public function __construct(private readonly SettingStore $settings) {}

    public function send(string $recipient, string $message): array
    {
        $apiKey = (string) $this->settings->get('sms.api_key', '');
        $username = (string) $this->settings->get('sms.username', '');
        if ($apiKey === '' || $username === '') {
            throw new RuntimeException('Add the Africa’s Talking username and API key first.');
        }

        $host = $this->host();
        try {
            $response = Http::withHeaders(['apiKey' => $apiKey])->asForm()->timeout(10)->retry(2, 300)
                ->post($host.'/version1/messaging', [
                    'username' => $username,
                    'to' => $recipient,
                    'message' => $message,
                    'from' => (string) $this->settings->get('sms.sender_id', 'KORENGSS'),
                    'enqueue' => 1,
                ]);
        } catch (\Throwable) {
            throw new RuntimeException('The SMS provider could not be reached. The message is available for retry.');
        }
        if (! $response->successful()) {
            throw new RuntimeException('The SMS provider did not accept the message. Check the connection and try again.');
        }
        $recipientResult = data_get($response->json(), 'SMSMessageData.Recipients.0', []);
        $statusCode = (string) data_get($recipientResult, 'statusCode', '');

        return [
            'accepted' => in_array($statusCode, ['100', '101', '102'], true),
            'provider_message_id' => data_get($recipientResult, 'messageId'),
            'detail' => in_array($statusCode, ['100', '101', '102'], true) ? 'Accepted by the SMS provider.' : 'The provider did not accept this number.',
        ];
    }

    public function balance(): array
    {
        $apiKey = (string) $this->settings->get('sms.api_key', '');
        $username = (string) $this->settings->get('sms.username', '');
        if ($apiKey === '' || $username === '') {
            return ['available' => false, 'balance' => null];
        }
        try {
            $response = Http::withHeaders(['apiKey' => $apiKey])->timeout(10)->retry(2, 300)
                ->get($this->host().'/version1/user', ['username' => $username]);
            if (! $response->successful()) {
                return ['available' => false, 'balance' => null];
            }
            $balance = data_get($response->json(), 'UserData.balance');

            return ['available' => is_string($balance), 'balance' => is_string($balance) ? $balance : null];
        } catch (\Throwable) {
            return ['available' => false, 'balance' => null];
        }
    }

    private function host(): string
    {
        return $this->settings->get('sms.environment', 'sandbox') === 'production'
            ? 'https://api.africastalking.com'
            : 'https://api.sandbox.africastalking.com';
    }
}
