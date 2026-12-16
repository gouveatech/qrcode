<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode\Internal;

use GouveaTech\QrCode\ErrorCorrectionLevel;

/**
 * Draws the function patterns of one version, places the codewords and applies a mask.
 * Modules are addressed by row and column; true is dark.
 *
 * @internal
 */
final class MatrixBuilder
{
    private readonly int $size;

    /** @var array<int, bool> Modules indexed by row * size + column. */
    private array $modules;

    /** @var array<int, bool> Modules that do not carry data. */
    private array $reserved;

    public function __construct(private readonly int $version)
    {
        $this->size = Tables::size($version);
        $this->modules = array_fill(0, $this->size * $this->size, false);
        $this->reserved = $this->modules;
        $this->drawTiming();
        $this->drawFinders();
        $this->drawAlignment();
        $this->reserveFormat();
        $this->drawVersion();
    }

    /**
     * Places the codewords, most significant bit first, in two-module columns from the right,
     * alternately upwards and downwards. Remainder modules stay light.
     *
     * @param list<int> $codewords
     */
    public function placeData(#[\SensitiveParameter] array $codewords): void
    {
        $bits = '';
        foreach ($codewords as $codeword) {
            $bits .= Segment::binary($codeword, 8);
        }
        $length = \strlen($bits);
        $index = 0;
        $upward = true;
        for ($right = $this->size - 1; $right > 0; $right -= 2) {
            if ($right === 6) {
                $right = 5; // The vertical timing column is skipped.
            }
            for ($step = 0; $step < $this->size; $step++) {
                $row = $upward ? $this->size - 1 - $step : $step;
                foreach ([$right, $right - 1] as $column) {
                    $at = $row * $this->size + $column;
                    if (!$this->reserved[$at]) {
                        $this->modules[$at] = $index < $length && $bits[$index] === '1';
                        $index++;
                    }
                }
            }
            $upward = !$upward;
        }
    }

    /**
     * The finished symbol with one mask and its format information. The builder is not changed.
     *
     * @return list<list<bool>>
     */
    public function masked(ErrorCorrectionLevel $level, int $mask): array
    {
        $copy = clone $this;
        foreach ($copy->modules as $at => $dark) {
            if (!$copy->reserved[$at] && self::maskApplies($mask, intdiv($at, $copy->size), $at % $copy->size)) {
                $copy->modules[$at] = !$dark;
            }
        }
        $copy->drawFormat(Bch::formatBits($level, $mask));

        $rows = [];
        for ($row = 0; $row < $copy->size; $row++) {
            $line = [];
            for ($column = 0; $column < $copy->size; $column++) {
                $line[] = $copy->modules[$row * $copy->size + $column];
            }
            $rows[] = $line;
        }

        return $rows;
    }

    /** Number of modules available for data and remainder bits. */
    public function dataModules(): int
    {
        return \count(array_filter($this->reserved, static fn (bool $reserved): bool => !$reserved));
    }

    public static function maskApplies(int $mask, int $row, int $column): bool
    {
        return match ($mask) {
            0 => ($row + $column) % 2 === 0,
            1 => $row % 2 === 0,
            2 => $column % 3 === 0,
            3 => ($row + $column) % 3 === 0,
            4 => (intdiv($row, 2) + intdiv($column, 3)) % 2 === 0,
            5 => $row * $column % 2 + $row * $column % 3 === 0,
            6 => ($row * $column % 2 + $row * $column % 3) % 2 === 0,
            default => (($row + $column) % 2 + $row * $column % 3) % 2 === 0,
        };
    }

    private function reserve(int $row, int $column, bool $dark): void
    {
        $at = $row * $this->size + $column;
        $this->modules[$at] = $dark;
        $this->reserved[$at] = true;
    }

    private function drawTiming(): void
    {
        for ($i = 0; $i < $this->size; $i++) {
            $this->reserve(6, $i, $i % 2 === 0);
            $this->reserve($i, 6, $i % 2 === 0);
        }
    }

    /** The three 7x7 finder patterns with their one module light separators. */
    private function drawFinders(): void
    {
        foreach ([[3, 3], [3, $this->size - 4], [$this->size - 4, 3]] as [$centreRow, $centreColumn]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $row = $centreRow + $dy;
                    $column = $centreColumn + $dx;
                    if ($row >= 0 && $row < $this->size && $column >= 0 && $column < $this->size) {
                        $ring = max(abs($dx), abs($dy));
                        $this->reserve($row, $column, $ring !== 2 && $ring !== 4);
                    }
                }
            }
        }
    }

    /** 5x5 alignment patterns, except where a finder pattern is. */
    private function drawAlignment(): void
    {
        $positions = Tables::alignmentPositions($this->version);
        $last = \count($positions) - 1;
        foreach ($positions as $i => $centreRow) {
            foreach ($positions as $j => $centreColumn) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $last) || ($i === $last && $j === 0)) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->reserve($centreRow + $dy, $centreColumn + $dx, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }
    }

    private function reserveFormat(): void
    {
        foreach ($this->formatPositions() as $positions) {
            foreach ($positions as [$row, $column]) {
                $this->reserve($row, $column, false);
            }
        }
        $this->reserve($this->size - 8, 8, true); // The dark module.
    }

    private function drawFormat(int $bits): void
    {
        foreach ($this->formatPositions() as $bit => $positions) {
            foreach ($positions as [$row, $column]) {
                $this->modules[$row * $this->size + $column] = ($bits >> $bit & 1) === 1;
            }
        }
    }

    /**
     * Both copies of each of the 15 format bits, as [row, column], indexed by bit number
     * (0 is the least significant).
     *
     * @return list<array{array{int, int}, array{int, int}}>
     */
    private function formatPositions(): array
    {
        $positions = [];
        for ($bit = 0; $bit < 15; $bit++) {
            $first = match (true) {
                $bit < 6 => [$bit, 8],
                $bit === 6 => [7, 8],
                $bit === 7 => [8, 8],
                $bit === 8 => [8, 7],
                default => [8, 14 - $bit],
            };
            $second = $bit < 8 ? [8, $this->size - 1 - $bit] : [$this->size - 15 + $bit, 8];
            $positions[] = [$first, $second];
        }

        return $positions;
    }

    /** Version information blocks of 6x3 modules, from version 7 on. */
    private function drawVersion(): void
    {
        if ($this->version < 7) {
            return;
        }
        $bits = Bch::versionBits($this->version);
        for ($i = 0; $i < 18; $i++) {
            $dark = ($bits >> $i & 1) === 1;
            $long = $this->size - 11 + $i % 3;
            $short = intdiv($i, 3);
            $this->reserve($short, $long, $dark);
            $this->reserve($long, $short, $dark);
        }
    }
}
