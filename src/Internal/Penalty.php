<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode\Internal;

/**
 * Mask evaluation score of ISO/IEC 18004; lower is better. The score only guides the choice of
 * a mask: every mask gives a decodable symbol.
 *
 * @internal
 */
final class Penalty
{
    /**
     * @param list<list<bool>> $modules
     */
    public static function score(array $modules): int
    {
        $size = \count($modules);
        $rows = [];
        $columns = array_fill(0, $size, '');
        $dark = 0;
        foreach ($modules as $line) {
            $row = '';
            foreach ($line as $column => $module) {
                $character = $module ? '1' : '0';
                $row .= $character;
                $columns[$column] .= $character;
            }
            $dark += substr_count($row, '1');
            $rows[] = $row;
        }

        $score = self::boxes($rows);
        foreach ([...$rows, ...$columns] as $line) {
            $score += self::runs($line) + self::finderLike($line);
        }

        // 10 points for every full 5% of distance between the dark share and 50%.
        return $score + intdiv(abs($dark * 20 - $size * $size * 10), $size * $size) * 10;
    }

    /** Runs of five or more modules of one colour: 3 points, plus 1 for each module beyond five. */
    public static function runs(string $line): int
    {
        $score = 0;
        preg_match_all('/0{5,}|1{5,}/', $line, $matches);
        foreach ($matches[0] as $run) {
            $score += \strlen($run) - 2;
        }

        return $score;
    }

    /**
     * 40 points for each 1:1:3:1:1 finder-like sequence with four light modules before or after
     * it. The area outside the symbol counts as light (the quiet zone).
     */
    public static function finderLike(string $line): int
    {
        $padded = '0000' . $line . '0000';
        $score = 0;
        for ($at = strpos($padded, '1011101'); $at !== false; $at = strpos($padded, '1011101', $at + 1)) {
            if (substr($padded, $at - 4, 4) === '0000' || substr($padded, $at + 7, 4) === '0000') {
                $score += 40;
            }
        }

        return $score;
    }

    /**
     * 3 points for every 2x2 block of one colour, overlapping blocks included.
     *
     * @param list<string> $rows
     */
    public static function boxes(array $rows): int
    {
        $score = 0;
        for ($y = 1, $size = \count($rows); $y < $size; $y++) {
            for ($x = 1, $width = \strlen($rows[$y]); $x < $width; $x++) {
                $colour = $rows[$y][$x];
                if ($rows[$y][$x - 1] === $colour && $rows[$y - 1][$x] === $colour && $rows[$y - 1][$x - 1] === $colour) {
                    $score += 3;
                }
            }
        }

        return $score;
    }
}
