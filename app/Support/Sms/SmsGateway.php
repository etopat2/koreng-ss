<?php

declare(strict_types=1);

namespace App\Support\Sms;

interface SmsGateway
{
    /** @return array{accepted: bool, provider_message_id: ?string, detail: string} */
    public function send(string $recipient, string $message): array;

    /** @return array{available: bool, balance: ?string} */
    public function balance(): array;
}
