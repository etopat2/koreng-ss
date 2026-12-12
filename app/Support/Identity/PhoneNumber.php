<?php

declare(strict_types=1);

namespace App\Support\Identity;

use Illuminate\Validation\ValidationException;

final class PhoneNumber
{
    public static function normalize(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', trim($phone)) ?? '';
        if (preg_match('/^0([237]\d{8})$/', $digits, $matches) === 1) {
            $digits = '256'.$matches[1];
        } elseif (preg_match('/^256([237]\d{8})$/', $digits) !== 1) {
            throw ValidationException::withMessages(['phone' => 'Enter a valid Uganda phone number.']);
        }

        return '+'.$digits;
    }
}
