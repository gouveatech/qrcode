<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode\Internal;

/**
 * Reed-Solomon error correction over GF(256) with the QR primitive polynomial
 * x^8 + x^4 + x^3 + x^2 + 1 (0x11D) and generator element 2.
 *
 * @internal
 */
final class ReedSolomon
{
    /** @var list<int> */
    private array $exp = [];

    /** @var array<int, int> */
    private array $log = [];

    /** @var array<int, list<int>> */
    private array $generators = [];

    public function __construct()
    {
        $value = 1;
        for ($power = 0; $power < 255; $power++) {
            $this->exp[] = $value;
            $this->log[$value] = $power;
            $value <<= 1;
            if ($value > 255) {
                $value ^= 0x11D;
            }
        }
    }

    public function multiply(int $a, int $b): int
    {
        return $a === 0 || $b === 0 ? 0 : $this->exp[($this->log[$a] + $this->log[$b]) % 255];
    }

    /**
     * Coefficients of (x - 2^0)(x - 2^1)...(x - 2^(degree-1)), highest power first.
     *
     * @return list<int>
     */
    public function generator(int $degree): array
    {
        if (!isset($this->generators[$degree])) {
            $polynomial = [1];
            for ($i = 0; $i < $degree; $i++) {
                $next = $polynomial;
                $next[] = 0;
                foreach ($polynomial as $position => $coefficient) {
                    $next[$position + 1] ^= $this->multiply($coefficient, $this->exp[$i]);
                }
                $polynomial = array_values($next);
            }
            $this->generators[$degree] = $polynomial;
        }

        return $this->generators[$degree];
    }

    /**
     * Error correction codewords: the remainder of data * x^degree divided by the generator.
     *
     * @param list<int> $data
     *
     * @return list<int>
     */
    public function remainder(#[\SensitiveParameter] array $data, int $degree): array
    {
        $generator = $this->generator($degree);
        $remainder = array_fill(0, $degree, 0);
        foreach ($data as $codeword) {
            $factor = $codeword ^ $remainder[0];
            array_shift($remainder);
            $remainder[] = 0;
            if ($factor !== 0) {
                for ($i = 0; $i < $degree; $i++) {
                    $remainder[$i] ^= $this->multiply($generator[$i + 1], $factor);
                }
            }
        }

        return array_values($remainder);
    }
}
