<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode;

/**
 * When to declare UTF-8 with an ECI header (assignment number 26) before byte mode data.
 * Numeric and alphanumeric symbols never carry an ECI header.
 */
enum EciMode: string
{
    /** Declare UTF-8 only when the data has non-ASCII bytes and is well-formed UTF-8. */
    case Auto = 'auto';
    /** Always declare UTF-8 in byte mode; data that is not well-formed UTF-8 is refused. */
    case Utf8 = 'utf8';
    /** Never emit an ECI header. */
    case None = 'none';
}
