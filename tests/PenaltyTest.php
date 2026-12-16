<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode\Tests;

use GouveaTech\QrCode\Internal\MatrixBuilder;
use GouveaTech\QrCode\Internal\Penalty;
use PHPUnit\Framework\TestCase;

final class PenaltyTest extends TestCase
{
    public function testRuns(): void
    {
        self::assertSame(0, Penalty::runs('1111000010'));
        self::assertSame(3, Penalty::runs('11111'));
        self::assertSame(7, Penalty::runs('0000001111100'));
    }

    public function testFinderLikeSequences(): void
    {
        self::assertSame(40, Penalty::finderLike('1110111010000111'));
        self::assertSame(40, Penalty::finderLike('1110000101110111'));
        self::assertSame(40, Penalty::finderLike('1011101'), 'the quiet zone counts as light');
        self::assertSame(0, Penalty::finderLike('111101110111'));
    }

    public function testBoxes(): void
    {
        self::assertSame(3, Penalty::boxes(['11', '11']));
        self::assertSame(12, Penalty::boxes(['000', '000', '000']));
        self::assertSame(0, Penalty::boxes(['10', '01']));
    }

    public function testDarkShare(): void
    {
        // A checkerboard has no runs or boxes and is half dark.
        $board = [];
        $even = [true, false, true, false, true, false, true, false, true, false];
        $odd = array_map(static fn (bool $dark): bool => !$dark, $even);
        for ($y = 0; $y < 5; $y++) {
            array_push($board, $even, $odd);
        }
        self::assertSame(0, Penalty::score($board));

        // All light: 10 runs of 10 per direction, 81 boxes and 50% away from half.
        $light = array_fill(0, 10, array_fill(0, 10, false));
        self::assertSame(20 * 8 + 81 * 3 + 100, Penalty::score($light));
    }

    public function testMaskPatterns(): void
    {
        $expected = [
            0 => [true, false, true],
            1 => [true, true, true],
            2 => [true, false, false],
            3 => [true, false, false],
        ];
        foreach ($expected as $mask => $values) {
            foreach ($values as $column => $value) {
                self::assertSame($value, MatrixBuilder::maskApplies($mask, 0, $column), "mask $mask column $column");
            }
        }
        self::assertTrue(MatrixBuilder::maskApplies(4, 2, 3));
        self::assertTrue(MatrixBuilder::maskApplies(5, 2, 3));
        self::assertTrue(MatrixBuilder::maskApplies(6, 1, 1));
        self::assertFalse(MatrixBuilder::maskApplies(7, 1, 1));
    }
}
