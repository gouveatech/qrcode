<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode\Exception;

/** The data does not fit in the requested version, or in any version. */
final class CapacityExceededException extends \LengthException implements QrCodeException
{
}
