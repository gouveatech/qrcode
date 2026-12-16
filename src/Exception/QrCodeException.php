<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode\Exception;

/**
 * Implemented by every exception of this library. Messages never contain the encoded data.
 */
interface QrCodeException extends \Throwable
{
}
