<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode\Exception;

/** The data cannot be encoded as requested: empty, or incompatible with the chosen mode or ECI. */
final class InvalidDataException extends \InvalidArgumentException implements QrCodeException
{
}
