<?php

declare(strict_types=1);

namespace App\Support\Sms;

class SimulationGateway implements SmsGateway
{
    public function send(string $recipient, string $message): array
    {
        return ['accepted' => false, 'provider_message_id' => null, 'detail' => 'Not sent - live SMS is off'];
    }

    public function balance(): array
    {
        return ['available' => false, 'balance' => null];
    }
}
