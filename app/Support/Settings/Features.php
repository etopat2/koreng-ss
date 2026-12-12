<?php

declare(strict_types=1);

namespace App\Support\Settings;

final class Features
{
    public function __construct(private readonly SettingStore $settings) {}

    public function enabled(string $feature): bool
    {
        return (bool) $this->settings->get("features.{$feature}.enabled", $feature === 'boarding');
    }
}
