<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode;

use GouveaTech\QrCode\Exception\InvalidOptionException;
use GouveaTech\QrCode\Internal\Tables;

/**
 * Immutable encoding options. A null version, mask or mode is chosen automatically.
 */
final class QrCodeOptions
{
    public function __construct(
        public readonly ErrorCorrectionLevel $errorCorrection = ErrorCorrectionLevel::Medium,
        public readonly ?int $version = null,
        public readonly ?int $mask = null,
        public readonly ?EncodingMode $mode = null,
        public readonly EciMode $eci = EciMode::Auto,
    ) {
        if ($version !== null && ($version < Tables::MIN_VERSION || $version > Tables::MAX_VERSION)) {
            throw new InvalidOptionException('The version must be between 1 and 40.');
        }
        if ($mask !== null && ($mask < 0 || $mask > 7)) {
            throw new InvalidOptionException('The mask must be between 0 and 7.');
        }
    }
}
