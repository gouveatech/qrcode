<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode;

/**
 * Data encoding mode. One symbol uses a single mode for the whole content.
 * Kanji mode is not implemented.
 */
enum EncodingMode: string
{
    /** Digits 0-9, about 3.33 bits each. */
    case Numeric = 'numeric';
    /** Digits, uppercase A-Z, space and $ % * + - . / : (5.5 bits each). */
    case Alphanumeric = 'alphanumeric';
    /** Any byte sequence, 8 bits each. */
    case Byte = 'byte';
}
