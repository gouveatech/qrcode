<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode;

use GouveaTech\QrCode\Exception\CapacityExceededException;
use GouveaTech\QrCode\Exception\InvalidOptionException;
use GouveaTech\QrCode\Internal\Codewords;
use GouveaTech\QrCode\Internal\MatrixBuilder;
use GouveaTech\QrCode\Internal\Penalty;
use GouveaTech\QrCode\Internal\Segment;
use GouveaTech\QrCode\Internal\Tables;
use GouveaTech\QrCode\Renderer\PngRenderer;
use GouveaTech\QrCode\Renderer\RendererInterface;
use GouveaTech\QrCode\Renderer\SvgRenderer;
use GouveaTech\QrCode\Renderer\TextRenderer;

/**
 * An encoded QR Code (Model 2) symbol. Immutable; it keeps the modules, not the encoded data.
 */
final class QrCode
{
    /** No symbol holds more characters than this (version 40-L, numeric mode). */
    public const MAX_DATA_LENGTH = 7089;

    private function __construct(
        private readonly QrMatrix $matrix,
        private readonly int $version,
        private readonly ErrorCorrectionLevel $errorCorrection,
        private readonly int $mask,
        private readonly EncodingMode $mode,
        private readonly bool $eci,
    ) {
    }

    /**
     * Encodes bytes into a symbol. Text should be UTF-8.
     *
     * @throws Exception\InvalidDataException      empty data, or data that does not suit the mode or ECI
     * @throws Exception\CapacityExceededException the data does not fit
     */
    public static function encode(#[\SensitiveParameter] string $data, ?QrCodeOptions $options = null): self
    {
        $options ??= new QrCodeOptions();
        if (\strlen($data) > self::MAX_DATA_LENGTH) {
            throw new CapacityExceededException('The data is longer than any QR Code can hold.');
        }
        $segment = Segment::create($data, $options->mode, $options->eci);
        $level = $options->errorCorrection;
        $version = self::selectVersion($segment, $level, $options->version);

        $codewords = Codewords::data($segment->bits($version), Tables::dataCodewords($version, $level));
        $builder = new MatrixBuilder($version);
        $builder->placeData(Codewords::interleave($codewords, $version, $level));

        if ($options->mask !== null) {
            $mask = $options->mask;
            $modules = $builder->masked($level, $mask);
        } else {
            // Lowest penalty; a tie keeps the lower mask number.
            $mask = 0;
            $modules = $builder->masked($level, 0);
            $best = Penalty::score($modules);
            for ($candidate = 1; $candidate < 8; $candidate++) {
                $masked = $builder->masked($level, $candidate);
                $score = Penalty::score($masked);
                if ($score < $best) {
                    [$mask, $modules, $best] = [$candidate, $masked, $score];
                }
            }
        }

        return new self(new QrMatrix($modules), $version, $level, $mask, $segment->mode, $segment->eci);
    }

    /**
     * Characters (bytes in byte mode) that fit in a version, level and mode.
     * $eci reserves the 12 bits of the UTF-8 header, which only byte mode uses.
     */
    public static function capacity(int $version, ErrorCorrectionLevel $level, EncodingMode $mode, bool $eci = false): int
    {
        if ($version < Tables::MIN_VERSION || $version > Tables::MAX_VERSION) {
            throw new InvalidOptionException('The version must be between 1 and 40.');
        }

        return Segment::capacity($version, $level, $mode, $eci && $mode === EncodingMode::Byte);
    }

    public function matrix(): QrMatrix
    {
        return $this->matrix;
    }

    public function version(): int
    {
        return $this->version;
    }

    public function errorCorrection(): ErrorCorrectionLevel
    {
        return $this->errorCorrection;
    }

    public function mask(): int
    {
        return $this->mask;
    }

    public function mode(): EncodingMode
    {
        return $this->mode;
    }

    /** Whether the symbol declares UTF-8 with an ECI header. */
    public function usesEci(): bool
    {
        return $this->eci;
    }

    public function render(RendererInterface $renderer): string
    {
        return $renderer->render($this->matrix);
    }

    public function toSvg(?SvgRenderer $renderer = null): string
    {
        return $this->render($renderer ?? new SvgRenderer());
    }

    public function toPng(?PngRenderer $renderer = null): string
    {
        return $this->render($renderer ?? new PngRenderer());
    }

    public function toText(?TextRenderer $renderer = null): string
    {
        return $this->render($renderer ?? new TextRenderer());
    }

    private static function selectVersion(Segment $segment, ErrorCorrectionLevel $level, ?int $requested): int
    {
        $last = $requested ?? Tables::MAX_VERSION;
        for ($version = $requested ?? Tables::MIN_VERSION; $version <= $last; $version++) {
            if ($segment->length() <= Segment::capacity($version, $level, $segment->mode, $segment->eci)) {
                return $version;
            }
        }

        throw new CapacityExceededException($requested === null
            ? 'The data does not fit in any version with this error correction level.'
            : 'The data does not fit in the requested version with this error correction level.');
    }
}
