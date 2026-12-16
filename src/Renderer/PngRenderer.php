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
 * PNG with a two colour palette, one bit per pixel. Needs neither GD nor Imagick.
 *
 * With ext-zlib the image data is compressed; without it (or with $compress false) the same
 * pixels are written in uncompressed deflate blocks, which makes a larger, equally valid file.
 */
final class PngRenderer extends ImageRenderer
{
    private const SIGNATURE = "\x89PNG\r\n\x1a\n";

    public function __construct(
        int $scale = self::DEFAULT_SCALE,
        int $margin = self::DEFAULT_MARGIN,
        string $foreground = '#000000',
        string $background = '#ffffff',
        private readonly bool $compress = true,
    ) {
        parent::__construct($scale, $margin, $foreground, $background);
    }

    public function render(QrMatrix $matrix): string
    {
        $pixels = $this->pixelSize($matrix);

        return self::SIGNATURE
            // Width, height, bit depth 1, colour type 3 (palette), deflate, adaptive filtering, no interlace.
            . self::chunk('IHDR', pack('NNC5', $pixels, $pixels, 1, 3, 0, 0, 0))
            . self::chunk('PLTE', $this->rgb($this->background) . $this->rgb($this->foreground))
            . self::chunk('IDAT', $this->zlibStream($this->scanlines($matrix, $pixels)))
            . self::chunk('IEND', '');
    }

    /** Every pixel row: the filter byte 0 and the packed palette indexes (1 is a dark module). */
    private function scanlines(QrMatrix $matrix, int $pixels): string
    {
        $border = str_repeat('0', $this->margin * $this->scale);
        $margin = str_repeat($this->pack(str_repeat('0', $pixels)), $this->margin * $this->scale);

        $data = $margin;
        foreach ($matrix->rows() as $row) {
            $line = $border;
            foreach ($row as $dark) {
                $line .= str_repeat($dark ? '1' : '0', $this->scale);
            }
            $data .= str_repeat($this->pack($line . $border), $this->scale);
        }

        return $data . $margin;
    }

    private function pack(string $bits): string
    {
        $line = "\x00";
        foreach (str_split($bits, 8) as $byte) {
            $line .= \chr((int) bindec(str_pad($byte, 8, '0')) & 0xFF);
        }

        return $line;
    }

    private function zlibStream(string $data): string
    {
        if ($this->compress && \function_exists('gzcompress')) {
            $compressed = gzcompress($data, 9);
            if ($compressed !== false) {
                return $compressed;
            }
        }
        // zlib header, stored deflate blocks of at most 65535 bytes, Adler-32 (RFC 1950 and 1951).
        $stream = "\x78\x01";
        $blocks = str_split($data, 65535);
        $last = \count($blocks) - 1;
        foreach ($blocks as $i => $block) {
            $stream .= ($i === $last ? "\x01" : "\x00") . pack('vv', \strlen($block), \strlen($block) ^ 0xFFFF) . $block;
        }

        return $stream . hash('adler32', $data, true);
    }

    private function rgb(Color $color): string
    {
        return pack('C3', $color->red, $color->green, $color->blue);
    }

    private static function chunk(string $type, string $data): string
    {
        return pack('N', \strlen($data)) . $type . $data . hash('crc32b', $type . $data, true);
    }
}
