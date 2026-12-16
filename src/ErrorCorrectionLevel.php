<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode;

/**
 * Error correction level. A higher level survives more damage and holds less data.
 * The percentages are the approximate share of codewords that can be recovered.
 */
enum ErrorCorrectionLevel: string
{
    case Low = 'L';
    case Medium = 'M';
    case Quartile = 'Q';
    case High = 'H';

    public function recoveryPercent(): int
    {
        return match ($this) {
            self::Low => 7,
            self::Medium => 15,
            self::Quartile => 25,
            self::High => 30,
        };
    }
}
