<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 *
 * A vCard 3.0 contact with fictitious data. The application builds the text, including the
 * vCard escaping; the library encodes it.
 */

declare(strict_types=1);

use GouveaTech\QrCode\ErrorCorrectionLevel;
use GouveaTech\QrCode\QrCode;
use GouveaTech\QrCode\QrCodeOptions;

require __DIR__ . '/../vendor/autoload.php';

$escape = static fn (string $value): string => addcslashes($value, "\\;,");
$card = implode("\r\n", [
    'BEGIN:VCARD',
    'VERSION:3.0',
    'N:' . $escape('Exemplo') . ';' . $escape('Ana'),
    'FN:' . $escape('Ana Exemplo'),
    'ORG:' . $escape('Empresa Fictícia, Ltda.'),
    'EMAIL:ana@example.com',
    'END:VCARD',
]) . "\r\n";

$qr = QrCode::encode($card, new QrCodeOptions(ErrorCorrectionLevel::Quartile));

printf("%d bytes, version %d, level %s, UTF-8 declared: %s\n", strlen($card), $qr->version(), $qr->errorCorrection()->value, $qr->usesEci() ? 'yes' : 'no');

/* Expected output:
122 bytes, version 9, level Q, UTF-8 declared: yes
*/
