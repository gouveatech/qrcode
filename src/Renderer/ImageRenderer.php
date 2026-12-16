<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode\Renderer;

use GouveaTech\QrCode\Exception\InvalidOptionException;
use GouveaTech\QrCode\Exception\RenderException;
use GouveaTech\QrCode\QrMatrix;

/**
 * Geometry and colours shared by the SVG and PNG renderers.
 *
 * The modules must be darker than the background, with a WCAG contrast ratio of at least
 * MIN_CONTRAST. It is a guard against unreadable or inverted symbols, not a guarantee that a
 * given printer and camera will read them.
 */
abstract class ImageRenderer implements RendererInterface
{
    public const DEFAULT_SCALE = 8;
    /** The quiet zone required by the specification, in modules. */
    public const DEFAULT_MARGIN = 4;
    public const MAX_SCALE = 100;
    public const MAX_MARGIN = 100;
    /** Largest width and height of an image, in pixels. */
    public const MAX_PIXELS = 8192;
    public const MIN_CONTRAST = 3.0;

    protected readonly Color $foreground;
    protected readonly Color $background;

    public function __construct(
        protected readonly int $scale = self::DEFAULT_SCALE,
        protected readonly int $margin = self::DEFAULT_MARGIN,
        string $foreground = '#000000',
        string $background = '#ffffff',
    ) {
        if ($scale < 1 || $scale > self::MAX_SCALE) {
            throw new InvalidOptionException('The scale must be between 1 and 100.');
        }
        if ($margin < 0 || $margin > self::MAX_MARGIN) {
            throw new InvalidOptionException('The margin must be between 0 and 100 modules.');
        }
        $this->foreground = Color::hex($foreground);
        $this->background = Color::hex($background);
        $contrast = ($this->background->luminance() + 0.05) / ($this->foreground->luminance() + 0.05);
        if ($contrast < self::MIN_CONTRAST) {
            throw new InvalidOptionException('The modules must be clearly darker than the background (contrast of 3:1 or more).');
        }
    }

    /** Width and height of the output in pixels. */
    public function pixelSize(QrMatrix $matrix): int
    {
        $pixels = ($matrix->size() + 2 * $this->margin) * $this->scale;
        if ($pixels > self::MAX_PIXELS) {
            throw new RenderException('The image would be larger than 8192 pixels; lower the scale or the margin.');
        }

        return $pixels;
    }
}
