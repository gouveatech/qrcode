<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode\Renderer;

use GouveaTech\QrCode\QrMatrix;

/**
 * Turns a module matrix into an output document. Implement it to add formats.
 */
interface RendererInterface
{
    public function render(QrMatrix $matrix): string;
}
