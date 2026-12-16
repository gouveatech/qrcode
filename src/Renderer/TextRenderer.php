<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode\Renderer;

use GouveaTech\QrCode\Exception\InvalidOptionException;
use GouveaTech\QrCode\QrMatrix;

/**
 * Text for terminals.
 *
 * By default two module rows share one line of Unicode half blocks. A terminal with a dark
 * background shows the blocks as light ink, so use $invert there. With $ascii each module is
 * two characters, "##" or two spaces.
 */
final class TextRenderer implements RendererInterface
{
    public function __construct(
        private readonly int $margin = ImageRenderer::DEFAULT_MARGIN,
        private readonly bool $invert = false,
        private readonly bool $ascii = false,
    ) {
        if ($margin < 0 || $margin > ImageRenderer::MAX_MARGIN) {
            throw new InvalidOptionException('The margin must be between 0 and 100 modules.');
        }
    }

    public function render(QrMatrix $matrix): string
    {
        $side = $matrix->size() + 2 * $this->margin;
        $blank = array_fill(0, $side, $this->invert);
        $border = array_fill(0, $this->margin, $this->invert);
        $rows = array_fill(0, $this->margin, $blank);
        foreach ($matrix->rows() as $row) {
            $ink = array_map(fn (bool $dark): bool => $dark !== $this->invert, $row);
            $rows[] = [...$border, ...$ink, ...$border];
        }
        $rows = [...$rows, ...array_fill(0, $this->margin, $blank)];

        $text = '';
        if ($this->ascii) {
            foreach ($rows as $row) {
                foreach ($row as $ink) {
                    $text .= $ink ? '##' : '  ';
                }
                $text .= "\n";
            }

            return $text;
        }
        for ($y = 0; $y < $side; $y += 2) {
            foreach ($rows[$y] as $x => $upper) {
                $lower = $rows[$y + 1][$x] ?? false;
                $text .= $upper ? ($lower ? "\u{2588}" : "\u{2580}") : ($lower ? "\u{2584}" : ' ');
            }
            $text .= "\n";
        }

        return $text;
    }
}
