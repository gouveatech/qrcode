<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 *
 * Wi-Fi configuration in the "WIFI:" text format that phone cameras recognize (a de facto
 * convention, not part of the QR specification). The network and password are fictitious.
 */

declare(strict_types=1);

use GouveaTech\QrCode\QrCode;
use GouveaTech\QrCode\Renderer\SvgRenderer;

require __DIR__ . '/../vendor/autoload.php';

// The application escapes \ ; , : and " inside the values.
$escape = static fn (string $value): string => addcslashes($value, '\\;,:"');
$content = sprintf('WIFI:T:WPA;S:%s;P:%s;;', $escape('Cafe; Centro'), $escape('synthetic-pass-123'));

$qr = QrCode::encode($content);
$renderer = new SvgRenderer(scale: 6);

printf("version %d, %d pixels wide\n", $qr->version(), $renderer->pixelSize($qr->matrix()));
echo $content, "\n";

/* Expected output:
version 4, 246 pixels wide
WIFI:T:WPA;S:Cafe\; Centro;P:synthetic-pass-123;;
*/
