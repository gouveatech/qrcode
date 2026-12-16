<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 *
 * Product and document identifiers. What an identifier means is a rule of the application; a
 * QR Code is not a signature and does not prove that a document is authentic.
 */

declare(strict_types=1);

use GouveaTech\QrCode\ErrorCorrectionLevel;
use GouveaTech\QrCode\QrCodeBuilder;

require __DIR__ . '/../vendor/autoload.php';

// The same version for every label keeps the printed size constant.
$labels = QrCodeBuilder::create()->errorCorrection(ErrorCorrectionLevel::High)->version(3);

foreach (['7891234567895', 'SKU-00042-BLUE', 'DOC-2026-000123/A'] as $identifier) {
    $qr = $labels->encode($identifier);
    printf("%-18s %-12s version %d, mask %d\n", $identifier, $qr->mode()->value, $qr->version(), $qr->mask());
}

/* Expected output:
7891234567895      numeric      version 3, mask 5
SKU-00042-BLUE     alphanumeric version 3, mask 3
DOC-2026-000123/A  alphanumeric version 3, mask 6
*/
