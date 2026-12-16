<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 *
 * A link, as SVG and PNG. The library only encodes the text: it never opens or checks the URL.
 */

declare(strict_types=1);

use GouveaTech\QrCode\QrCode;

require __DIR__ . '/../vendor/autoload.php';

$qr = QrCode::encode('https://gouveatech.dev.br');

printf("version %d, level %s, %s mode, %d modules\n", $qr->version(), $qr->errorCorrection()->value, $qr->mode()->value, $qr->matrix()->size());
echo substr($qr->toSvg(), 0, 4), "\n";
echo bin2hex(substr($qr->toPng(), 0, 4)), "\n";

/* Expected output:
version 2, level M, byte mode, 25 modules
<svg
89504e47
*/
