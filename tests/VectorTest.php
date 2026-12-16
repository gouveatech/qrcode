<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode\Tests;

use GouveaTech\QrCode\EciMode;
use GouveaTech\QrCode\EncodingMode;
use GouveaTech\QrCode\ErrorCorrectionLevel;
use GouveaTech\QrCode\Internal\Bch;
use GouveaTech\QrCode\Internal\Codewords;
use GouveaTech\QrCode\Internal\MatrixBuilder;
use GouveaTech\QrCode\Internal\ReedSolomon;
use GouveaTech\QrCode\Internal\Segment;
use GouveaTech\QrCode\Internal\Tables;
use PHPUnit\Framework\TestCase;

/**
 * Published vectors and internal consistency of the algorithms.
 */
final class VectorTest extends TestCase
{
    /** The worked example of ISO/IEC 18004: "01234567", version 1-M, numeric mode. */
    public function testStandardNumericExample(): void
    {
        $bits = Segment::create('01234567', null, EciMode::Auto)->bits(1);
        $data = Codewords::data($bits, Tables::dataCodewords(1, ErrorCorrectionLevel::Medium));

        self::assertSame([16, 32, 12, 86, 97, 128, 236, 17, 236, 17, 236, 17, 236, 17, 236, 17], $data);
        self::assertSame([165, 36, 212, 193, 237, 54, 199, 135, 44, 85], (new ReedSolomon())->remainder($data, 10));
    }

    /** The widely published "HELLO WORLD" example, version 1-M, alphanumeric mode. */
    public function testAlphanumericExample(): void
    {
        $bits = Segment::create('HELLO WORLD', null, EciMode::Auto)->bits(1);
        $data = Codewords::data($bits, 16);

        self::assertSame([32, 91, 11, 120, 209, 114, 220, 77, 67, 64, 236, 17, 236, 17, 236, 17], $data);
        self::assertSame([196, 35, 39, 119, 235, 215, 231, 226, 93, 23], (new ReedSolomon())->remainder($data, 10));
    }

    public function testEciHeaderBits(): void
    {
        // ECI indicator 0111, assignment 26, byte indicator 0100, count 2, the two bytes of "é".
        self::assertSame(
            '0111' . '00011010' . '0100' . '00000010' . '11000011' . '10101001',
            Segment::create("\u{e9}", null, EciMode::Auto)->bits(1),
        );
    }

    public function testGaloisFieldMultiplication(): void
    {
        $field = new ReedSolomon();

        self::assertSame(0, $field->multiply(0, 255));
        self::assertSame(29, $field->multiply(128, 2));
        for ($a = 1; $a < 256; $a += 7) {
            // Shift-and-add multiplication reduced by 0x11D, independent of the log tables.
            for ($b = 1; $b < 256; $b += 11) {
                $product = 0;
                for ($bit = 7; $bit >= 0; $bit--) {
                    $product <<= 1;
                    if ($product > 255) {
                        $product ^= 0x11D;
                    }
                    if (($b >> $bit & 1) === 1) {
                        $product ^= $a;
                    }
                }
                self::assertSame($product, $field->multiply($a, $b));
            }
        }
    }

    public function testGeneratorPolynomialsVanishAtTheirRoots(): void
    {
        $field = new ReedSolomon();
        foreach ([7, 10, 13, 17, 22, 26, 28, 30] as $degree) {
            $generator = $field->generator($degree);
            self::assertCount($degree + 1, $generator);
            $root = 1;
            for ($i = 0; $i < $degree; $i++) {
                $value = 0;
                foreach ($generator as $coefficient) {
                    $value = $field->multiply($value, $root) ^ $coefficient;
                }
                self::assertSame(0, $value, "degree $degree, root 2^$i");
                $root = $field->multiply($root, 2);
            }
        }
    }

    public function testFormatInformation(): void
    {
        self::assertSame('111011111000100', sprintf('%015b', Bch::formatBits(ErrorCorrectionLevel::Low, 0)));
        self::assertSame('101010000010010', sprintf('%015b', Bch::formatBits(ErrorCorrectionLevel::Medium, 0)));
        self::assertSame('011010101011111', sprintf('%015b', Bch::formatBits(ErrorCorrectionLevel::Quartile, 0)));
        self::assertSame('001011010001001', sprintf('%015b', Bch::formatBits(ErrorCorrectionLevel::High, 0)));

        $codes = [];
        foreach (ErrorCorrectionLevel::cases() as $level) {
            for ($mask = 0; $mask < 8; $mask++) {
                $codes[] = Bch::formatBits($level, $mask);
            }
        }
        self::assertSame(7, self::minimumDistance($codes));
    }

    public function testVersionInformation(): void
    {
        self::assertSame(0x07C94, Bch::versionBits(7));
        self::assertSame(0x085BC, Bch::versionBits(8));
        self::assertSame(0x28C69, Bch::versionBits(40));

        $codes = array_map(Bch::versionBits(...), range(7, 40));
        self::assertSame(8, self::minimumDistance($codes));
    }

    public function testCodewordTablesMatchTheModulesOfEverySymbol(): void
    {
        for ($version = 1; $version <= 40; $version++) {
            $modules = (new MatrixBuilder($version))->dataModules();
            self::assertSame(Tables::totalCodewords($version), intdiv($modules, 8), "version $version");
            self::assertContains($modules % 8, [0, 3, 4, 7], "remainder bits of version $version");
        }
    }

    public function testBlocksAddUpToTheTotal(): void
    {
        for ($version = 1; $version <= 40; $version++) {
            $previous = null;
            foreach (ErrorCorrectionLevel::cases() as $level) {
                $data = Tables::dataCodewords($version, $level);
                self::assertGreaterThan(0, $data);
                if ($previous !== null) {
                    self::assertLessThan($previous, $data, 'a higher level holds less data');
                }
                $previous = $data;
                $interleaved = Codewords::interleave(array_fill(0, $data, 1), $version, $level);
                self::assertCount(Tables::totalCodewords($version), $interleaved);
                self::assertSame(array_fill(0, $data, 1), \array_slice($interleaved, 0, $data));
            }
        }
    }

    public function testInterleavingPutsTheLongerBlocksLast(): void
    {
        // Version 5-Q has two blocks of 15 data codewords followed by two of 16.
        $data = range(0, 61);
        $interleaved = Codewords::interleave($data, 5, ErrorCorrectionLevel::Quartile);

        self::assertSame([0, 15, 30, 46], \array_slice($interleaved, 0, 4));
        self::assertSame([45, 61], \array_slice($interleaved, 60, 2));
    }

    public function testPaddingStopsAtTheCapacity(): void
    {
        self::assertSame([255], Codewords::data('11111111', 1));
        self::assertSame([254], Codewords::data('1111111', 1));
        self::assertSame([224, 236, 17], Codewords::data('111', 3));
    }

    public function testSegmentLengthsMatchTheCapacityFormulas(): void
    {
        foreach (EncodingMode::cases() as $mode) {
            $character = match ($mode) {
                EncodingMode::Numeric => '7',
                EncodingMode::Alphanumeric => 'A',
                EncodingMode::Byte => 'a',
            };
            foreach ([1, 9, 10, 26, 27, 40] as $version) {
                $level = ErrorCorrectionLevel::Medium;
                $capacity = Segment::capacity($version, $level, $mode, false);
                $available = Tables::dataCodewords($version, $level) * 8;
                $fits = Segment::create(str_repeat($character, $capacity), $mode, EciMode::None)->bits($version);
                $over = Segment::create(str_repeat($character, $capacity + 1), $mode, EciMode::None)->bits($version);

                self::assertLessThanOrEqual($available, \strlen($fits));
                if ($capacity < (1 << Segment::countBits($mode, $version)) - 1) {
                    self::assertGreaterThan($available, \strlen($over));
                }
            }
        }
    }

    /**
     * @param list<int> $codes
     */
    private static function minimumDistance(array $codes): int
    {
        $minimum = 64;
        foreach ($codes as $i => $a) {
            foreach (\array_slice($codes, $i + 1) as $b) {
                $minimum = min($minimum, substr_count(decbin($a ^ $b), '1'));
            }
        }

        return $minimum;
    }
}
