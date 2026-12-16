<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 *
 * Plain and UTF-8 text. The mode and the ECI header are chosen from the content.
 */

declare(strict_types=1);

use GouveaTech\QrCode\QrCode;

require __DIR__ . '/../vendor/autoload.php';

foreach (['20261216', 'ORDER 4815-B', 'Plain text', 'Ação e café'] as $text) {
    $qr = QrCode::encode($text);
    printf("%-13s version %d, %s%s\n", $qr->mode()->value, $qr->version(), $text, $qr->usesEci() ? ' (UTF-8 declared)' : '');
}

/* Expected output:
numeric       version 1, 20261216
alphanumeric  version 1, ORDER 4815-B
byte          version 1, Plain text
byte          version 2, Ação e café (UTF-8 declared)
*/
