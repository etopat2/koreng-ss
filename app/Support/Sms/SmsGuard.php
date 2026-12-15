<?php

declare(strict_types=1);

namespace App\Support\Sms;

use App\Domain\Communication\Models\SmsMessage;
use App\Support\Settings\SettingStore;
use Carbon\CarbonImmutable;

class SmsGuard
{
    public function __construct(private readonly SettingStore $settings) {}

    /** @return array{allowed: bool, reason: ?string} */
    public function check(string $recipient, string $message, bool $live): array
    {
        if (! $this->settings->get('sms.enabled', false)) {
            return ['allowed' => false, 'reason' => 'SMS is turned off for this school.'];
        }
        if (! preg_match('/^\+256[0-9]{9}$/', $recipient)) {
            return ['allowed' => false, 'reason' => 'Enter a valid Uganda number starting with +256.'];
        }
        if (in_array($recipient, (array) $this->settings->get('sms.opt_out_numbers', []), true)) {
            return ['allowed' => false, 'reason' => 'This number has asked not to receive school messages.'];
        }
        if (trim($message) === '') {
            return ['allowed' => false, 'reason' => 'Write a message before sending.'];
        }
        if (! $live) {
            return ['allowed' => true, 'reason' => null];
        }
        $quiet = (array) $this->settings->get('sms.quiet_hours', ['start' => '20:00', 'end' => '07:00']);
        $now = CarbonImmutable::now(config('app.timezone', 'Africa/Kampala'))->format('H:i');
        $start = (string) ($quiet['start'] ?? '20:00');
        $end = (string) ($quiet['end'] ?? '07:00');
        $isQuiet = $start > $end ? ($now >= $start || $now < $end) : ($now >= $start && $now < $end);
        if ($isQuiet) {
            return ['allowed' => false, 'reason' => 'This message is held until quiet hours end.'];
        }
        $cap = (int) $this->settings->get('sms.daily_cap', 100);
        if (SmsMessage::query()->whereDate('created_at', today())->whereIn('status', ['sent', 'queued', 'failed', 'delivered'])->count() >= $cap) {
            return ['allowed' => false, 'reason' => 'The school’s daily message limit has been reached.'];
        }

        return ['allowed' => true, 'reason' => null];
    }

    /** @return array{segments: int, encoding: string} */
    public function segments(string $message): array
    {
        $gsm = '/^[\x{000A}\x{000C}\x{000D}\x{0020}-\x{007E}£$¥èéùìòÇØøÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉÄÖÑÜ§¿äöñüà^{}\\\\\[~\]|€]*$/u';
        $gsm7 = preg_match($gsm, $message) === 1;
        $length = mb_strlen($message, 'UTF-8');
        if ($gsm7) {
            $length += substr_count($message, '^') + substr_count($message, '{') + substr_count($message, '}') + substr_count($message, '\\') + substr_count($message, '[') + substr_count($message, ']') + substr_count($message, '~') + substr_count($message, '|') + substr_count($message, '€');

            return ['segments' => max(1, $length <= 160 ? 1 : (int) ceil($length / 153)), 'encoding' => 'GSM-7'];
        }

        return ['segments' => max(1, $length <= 70 ? 1 : (int) ceil($length / 67)), 'encoding' => 'Unicode'];
    }
}
