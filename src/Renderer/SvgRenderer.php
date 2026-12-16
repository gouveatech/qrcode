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
 * Standalone SVG 1.1 document: one background rectangle and one path. It contains only numbers
 * and validated colours, never the encoded data. Needs no extension.
 */
final class SvgRenderer extends ImageRenderer
{
    public function render(QrMatrix $matrix): string
    {
        $pixels = $this->pixelSize($matrix);
        $side = $matrix->size() + 2 * $this->margin;
        $path = '';
        foreach ($matrix->rows() as $y => $row) {
            $start = null;
            $row[] = false; // Closes a run that reaches the right edge.
            foreach ($row as $x => $dark) {
                if ($dark) {
                    $start ??= $x;
                } elseif ($start !== null) {
                    // One rectangle for each horizontal run of dark modules.
                    $path .= sprintf('M%d %dh%dv1h-%dz', $start + $this->margin, $y + $this->margin, $x - $start, $x - $start);
                    $start = null;
                }
            }
        }

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" version="1.1" width="%1$d" height="%1$d" viewBox="0 0 %2$d %2$d" shape-rendering="crispEdges" role="img" aria-label="QR Code">'
            . '<rect width="%2$d" height="%2$d" fill="%3$s"/><path fill="%4$s" d="%5$s"/></svg>' . "\n",
            $pixels,
            $side,
            $this->background->toHex(),
            $this->foreground->toHex(),
            $path,
        );
    }
}
