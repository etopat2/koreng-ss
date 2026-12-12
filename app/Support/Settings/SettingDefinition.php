<?php

declare(strict_types=1);

namespace App\Support\Settings;

final readonly class SettingDefinition
{
    /** @param array<string, string> $validation */
    public function __construct(
        public string $key,
        public string $group,
        public string $type,
        public mixed $default,
        public string $label,
        public string $help,
        public array $validation = [],
        public string $permission = 'settings.manage',
        public bool $public = false,
        public bool $sensitive = false,
    ) {}
}
