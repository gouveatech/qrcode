<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode;

use GouveaTech\QrCode\Exception\InvalidOptionException;

/**
 * The immutable module matrix of a symbol, without the quiet zone. True is a dark module.
 */
final class QrMatrix
{
    private readonly int $size;

    /**
     * @param list<list<bool>> $rows a square matrix
     */
    public function __construct(private readonly array $rows)
    {
        $this->size = \count($rows);
        if ($this->size === 0) {
            throw new InvalidOptionException('A matrix needs at least one module.');
        }
        foreach ($rows as $row) {
            if (\count($row) !== $this->size) {
                throw new InvalidOptionException('A matrix must be square.');
            }
        }
    }

    public function size(): int
    {
        return $this->size;
    }

    /**
     * @param int $x column, from 0 at the left
     * @param int $y row, from 0 at the top
     */
    public function isDark(int $x, int $y): bool
    {
        if ($x < 0 || $y < 0 || $x >= $this->size || $y >= $this->size) {
            throw new InvalidOptionException('The module position is outside the matrix.');
        }

        return $this->rows[$y][$x];
    }

    /**
     * @return list<list<bool>>
     */
    public function rows(): array
    {
        return $this->rows;
    }
}
