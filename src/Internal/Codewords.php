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
 * Terminator, padding, error correction blocks and interleaving.
 *
 * @internal
 */
final class Codewords
{
    /**
     * Data codewords of the symbol: the segment bits, up to four terminator zeros, zeros up to a
     * byte boundary and the alternating pad bytes 236 and 17.
     *
     * @return list<int>
     */
    public static function data(#[\SensitiveParameter] string $bits, int $count): array
    {
        $capacity = $count * 8;
        $bits .= str_repeat('0', max(0, min(4, $capacity - \strlen($bits))));
        $bits .= str_repeat('0', (8 - \strlen($bits) % 8) % 8);

        $codewords = [];
        foreach (str_split($bits, 8) as $byte) {
            $codewords[] = (int) bindec($byte);
        }
        for ($pad = 0; \count($codewords) < $count; $pad++) {
            $codewords[] = $pad % 2 === 0 ? 236 : 17;
        }

        return $codewords;
    }

    /**
     * Splits the data into blocks (the longer ones last), adds error correction to each and
     * interleaves data codewords column by column, then error correction codewords.
     *
     * @param list<int> $data
     *
     * @return list<int>
     */
    public static function interleave(#[\SensitiveParameter] array $data, int $version, ErrorCorrectionLevel $level): array
    {
        $blocks = Tables::blocks($version, $level);
        $ecc = Tables::eccPerBlock($version, $level);
        $total = Tables::totalCodewords($version);
        $shortLength = intdiv($total, $blocks) - $ecc;
        $shortBlocks = $blocks - $total % $blocks;

        $reedSolomon = new ReedSolomon();
        $dataBlocks = [];
        $eccBlocks = [];
        $offset = 0;
        for ($i = 0; $i < $blocks; $i++) {
            $length = $shortLength + ($i < $shortBlocks ? 0 : 1);
            $block = \array_slice($data, $offset, $length);
            $offset += $length;
            $dataBlocks[] = $block;
            $eccBlocks[] = $reedSolomon->remainder($block, $ecc);
        }

        $result = [];
        for ($column = 0; $column <= $shortLength; $column++) {
            foreach ($dataBlocks as $block) {
                if (isset($block[$column])) {
                    $result[] = $block[$column];
                }
            }
        }
        for ($column = 0; $column < $ecc; $column++) {
            foreach ($eccBlocks as $block) {
                $result[] = $block[$column];
            }
        }

        return $result;
    }
}
