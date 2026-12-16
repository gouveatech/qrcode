<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode\Exception;

/** The symbol cannot be rendered with these settings. */
final class RenderException extends \RuntimeException implements QrCodeException
{
}
