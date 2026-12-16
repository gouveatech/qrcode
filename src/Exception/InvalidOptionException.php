<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode\Exception;

/** An encoding or rendering option is out of range or malformed. */
final class InvalidOptionException extends \InvalidArgumentException implements QrCodeException
{
}
