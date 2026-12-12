<?php

declare(strict_types=1);

namespace App\Support\Brand;

use InvalidArgumentException;

class Contrast
{
    public function ratio(string $foreground, string $background): float
    {
        return (max($this->luminance($foreground), $this->luminance($background)) + 0.05)
            / (min($this->luminance($foreground), $this->luminance($background)) + 0.05);
    }

    public function passes(string $foreground, string $background, float $minimum = 4.5): bool
    {
        return $this->ratio($foreground, $background) >= $minimum;
    }

    private function luminance(string $color): float
    {
        if (! preg_match('/^#?([a-f0-9]{6})$/i', $color, $matches)) {
            throw new InvalidArgumentException('Colors must be six-digit hexadecimal values.');
        }

        $channels = str_split($matches[1], 2);
        $linear = array_map(static function (string $channel): float {
            $value = hexdec($channel) / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, $channels);

        return (0.2126 * $linear[0]) + (0.7152 * $linear[1]) + (0.0722 * $linear[2]);
    }
}
