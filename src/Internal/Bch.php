<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode\Internal;

use GouveaTech\QrCode\ErrorCorrectionLevel;

/**
 * BCH protected format information (15 bits) and version information (18 bits).
 *
 * @internal
 */
final class Bch
{
    /** x^10 + x^8 + x^5 + x^4 + x^2 + x + 1 */
    private const FORMAT_GENERATOR = 0x537;
    private const FORMAT_MASK = 0x5412;
    /** x^12 + x^11 + x^10 + x^9 + x^8 + x^5 + x^2 + 1 */
    private const VERSION_GENERATOR = 0x1F25;

    public static function formatBits(ErrorCorrectionLevel $level, int $mask): int
    {
        $levelBits = match ($level) {
            ErrorCorrectionLevel::Low => 1,
            ErrorCorrectionLevel::Medium => 0,
            ErrorCorrectionLevel::Quartile => 3,
            ErrorCorrectionLevel::High => 2,
        };
        $data = $levelBits << 3 | $mask;

        return ($data << 10 | self::remainder($data, self::FORMAT_GENERATOR, 10)) ^ self::FORMAT_MASK;
    }

    public static function versionBits(int $version): int
    {
        return $version << 12 | self::remainder($version, self::VERSION_GENERATOR, 12);
    }

    /** Remainder of data * x^degree divided by the generator, in GF(2). */
    private static function remainder(int $data, int $generator, int $degree): int
    {
        $value = $data << $degree;
        for ($bit = 30; $bit >= $degree; $bit--) {
            if (($value >> $bit & 1) === 1) {
                $value ^= $generator << ($bit - $degree);
            }
        }

        return $value;
    }
}
