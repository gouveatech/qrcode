<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 *
 * Renders a Pix "copy and paste" string that was ALREADY BUILT by a payment provider or by
 * another component. The library does not build or validate BR Code, does not know amounts or
 * keys and does not talk to any bank. The string below is synthetic and cannot be paid.
 */

declare(strict_types=1);

use GouveaTech\QrCode\QrCode;

require __DIR__ . '/../vendor/autoload.php';

$payload = '00020126360014BR.GOV.BCB.PIX0114+55000000000005204000053039865802BR5907EXEMPLO6008SAOPAULO62070503***6304ABCD';

$qr = QrCode::encode($payload);

printf("%d characters, %s mode, version %d\n", strlen($payload), $qr->mode()->value, $qr->version());

/* Expected output:
109 characters, alphanumeric mode, version 5
*/
