<?php

declare(strict_types=1);

return [
    'school_id' => env('KSS_SCHOOL_ID'),
    'currency' => env('SCHOOL_CURRENCY', 'UGX'),
    'timezone' => env('APP_TIMEZONE', 'Africa/Kampala'),
    'brand' => [
        'colors' => [
            'crimson' => '#C8203F',
            'crimson-700' => '#A91834',
            'ribbon' => '#EB2351',
            'navy' => '#23405F',
            'navy-900' => '#15293F',
            'navy-100' => '#E3EAF2',
            'green' => '#1E7A3C',
            'green-bright' => '#00A04A',
            'green-tint' => '#E3F4E9',
            'sky' => '#3F99CB',
            'sky-text' => '#1F6F9F',
            'sky-tint' => '#E6F2F9',
            'gold' => '#F4B01E',
            'gold-tint' => '#FEF3D6',
            'gold-text' => '#7A5300',
            'coral' => '#EB4342',
            'ink' => '#14202B',
            'slate' => '#5B6B7A',
            'line' => '#DCE4EC',
            'mist' => '#F4F7FA',
            'white' => '#FFFFFF',
        ],
    ],
];
