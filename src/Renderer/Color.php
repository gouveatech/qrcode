<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode\Renderer;

use GouveaTech\QrCode\Exception\InvalidOptionException;

/**
 * An opaque RGB colour, accepted only as "#rgb" or "#rrggbb".
 */
final class Color
{
    private function __construct(
        public readonly int $red,
        public readonly int $green,
        public readonly int $blue,
    ) {
    }

    public static function hex(string $value): self
    {
        if (preg_match('/\A#(?:[0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})\z/', $value) !== 1) {
            throw new InvalidOptionException('A colour must be written as #rgb or #rrggbb.');
        }
        $digits = substr($value, 1);
        if (\strlen($digits) === 3) {
            $digits = $digits[0] . $digits[0] . $digits[1] . $digits[1] . $digits[2] . $digits[2];
        }

        return new self((int) hexdec(substr($digits, 0, 2)), (int) hexdec(substr($digits, 2, 2)), (int) hexdec(substr($digits, 4, 2)));
    }

    /** Lowercase "#rrggbb". */
    public function toHex(): string
    {
        return sprintf('#%02x%02x%02x', $this->red, $this->green, $this->blue);
    }

    /** WCAG relative luminance, from 0 (black) to 1 (white). */
    public function luminance(): float
    {
        $linear = static function (int $channel): float {
            $value = $channel / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        };

        return 0.2126 * $linear($this->red) + 0.7152 * $linear($this->green) + 0.0722 * $linear($this->blue);
    }
}
