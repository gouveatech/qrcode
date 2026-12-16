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
use GouveaTech\QrCode\Exception\CapacityExceededException;
use GouveaTech\QrCode\Exception\InvalidDataException;
use GouveaTech\QrCode\Exception\InvalidOptionException;
use GouveaTech\QrCode\Internal\Penalty;
use GouveaTech\QrCode\QrCode;
use GouveaTech\QrCode\QrCodeBuilder;
use GouveaTech\QrCode\QrCodeOptions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EncodingTest extends TestCase
{
    /**
     * @return iterable<string, array{string, EncodingMode}>
     */
    public static function modes(): iterable
    {
        yield 'digits' => ['0123456789', EncodingMode::Numeric];
        yield 'alphanumeric' => ['HELLO WORLD $%*+-./:42', EncodingMode::Alphanumeric];
        yield 'lowercase' => ['hello', EncodingMode::Byte];
        yield 'comma' => ['A,B', EncodingMode::Byte];
        yield 'utf-8' => ["Gouv\u{ea}a", EncodingMode::Byte];
        yield 'newline after digits' => ["123\n", EncodingMode::Byte];
        yield 'nul' => ["\0", EncodingMode::Byte];
    }

    #[DataProvider('modes')]
    public function testAutomaticMode(string $data, EncodingMode $mode): void
    {
        self::assertSame($mode, QrCode::encode($data)->mode());
    }

    public function testKnownCapacities(): void
    {
        $expected = [
            [40, ErrorCorrectionLevel::Low, 7089, 4296, 2953],
            [40, ErrorCorrectionLevel::Medium, 5596, 3391, 2331],
            [40, ErrorCorrectionLevel::Quartile, 3993, 2420, 1663],
            [40, ErrorCorrectionLevel::High, 3057, 1852, 1273],
            [1, ErrorCorrectionLevel::Low, 41, 25, 17],
            [1, ErrorCorrectionLevel::High, 17, 10, 7],
            [10, ErrorCorrectionLevel::Medium, 513, 311, 213],
        ];
        foreach ($expected as [$version, $level, $numeric, $alphanumeric, $byte]) {
            self::assertSame($numeric, QrCode::capacity($version, $level, EncodingMode::Numeric));
            self::assertSame($alphanumeric, QrCode::capacity($version, $level, EncodingMode::Alphanumeric));
            self::assertSame($byte, QrCode::capacity($version, $level, EncodingMode::Byte));
        }
        self::assertSame(2952, QrCode::capacity(40, ErrorCorrectionLevel::Low, EncodingMode::Byte, true));
        self::assertSame(7089, QrCode::capacity(40, ErrorCorrectionLevel::Low, EncodingMode::Numeric, true));
    }

    /** The smallest version that fits is chosen, at both sides of every boundary. */
    public function testAutomaticVersionAtEveryTransition(): void
    {
        foreach (ErrorCorrectionLevel::cases() as $level) {
            for ($version = 1; $version <= 40; $version++) {
                $capacity = QrCode::capacity($version, $level, EncodingMode::Byte);
                $options = new QrCodeOptions($level, mask: 0);
                self::assertSame($version, QrCode::encode(str_repeat('a', $capacity), $options)->version());
                if ($version < 40) {
                    self::assertSame($version + 1, QrCode::encode(str_repeat('a', $capacity + 1), $options)->version());
                }
            }
        }
    }

    public function testMaximumLengths(): void
    {
        $options = new QrCodeOptions(ErrorCorrectionLevel::Low, mask: 0);
        self::assertSame(40, QrCode::encode(str_repeat('9', 7089), $options)->version());

        $this->expectException(CapacityExceededException::class);
        QrCode::encode(str_repeat('9', 7090), $options);
    }

    public function testDataThatDoesNotFitAnyVersion(): void
    {
        $this->expectException(CapacityExceededException::class);
        QrCode::encode(str_repeat('a', 2954), new QrCodeOptions(ErrorCorrectionLevel::Low));
    }

    public function testExplicitVersion(): void
    {
        $qr = QrCode::encode('1', new QrCodeOptions(version: 12));
        self::assertSame(12, $qr->version());
        self::assertSame(65, $qr->matrix()->size());

        $this->expectException(CapacityExceededException::class);
        QrCode::encode(str_repeat('1', 100), new QrCodeOptions(version: 1));
    }

    public function testExplicitModeMustSuitTheData(): void
    {
        self::assertSame(EncodingMode::Byte, QrCode::encode('123', new QrCodeOptions(mode: EncodingMode::Byte))->mode());

        foreach ([['12A', EncodingMode::Numeric], ['abc', EncodingMode::Alphanumeric]] as [$data, $mode]) {
            try {
                QrCode::encode($data, new QrCodeOptions(mode: $mode));
                self::fail('Expected a refusal.');
            } catch (InvalidDataException $exception) {
                self::assertStringNotContainsString($data, $exception->getMessage());
            }
        }
    }

    public function testEmptyDataIsRefused(): void
    {
        $this->expectException(InvalidDataException::class);
        QrCode::encode('');
    }

    public function testEciPolicies(): void
    {
        $encode = static fn (string $data, EciMode $eci): bool => QrCode::encode($data, new QrCodeOptions(eci: $eci))->usesEci();

        self::assertFalse($encode('plain ascii', EciMode::Auto));
        self::assertTrue($encode("caf\u{e9}", EciMode::Auto));
        self::assertFalse($encode("\xFF\xFE binary", EciMode::Auto));
        self::assertTrue($encode('plain ascii', EciMode::Utf8));
        self::assertFalse($encode("caf\u{e9}", EciMode::None));
        self::assertFalse($encode('123', EciMode::Utf8));
        self::assertFalse($encode('ABC', EciMode::Utf8));

        $this->expectException(InvalidDataException::class);
        $encode("\xFF\xFE", EciMode::Utf8);
    }

    public function testEciTakesSpace(): void
    {
        $data = "\u{e9}" . str_repeat('a', 15); // 17 bytes, the capacity of 1-L without ECI.
        $level = ErrorCorrectionLevel::Low;

        self::assertSame(1, QrCode::encode($data, new QrCodeOptions($level, eci: EciMode::None))->version());
        self::assertSame(2, QrCode::encode($data, new QrCodeOptions($level))->version());
    }

    public function testRequestedErrorCorrectionIsNeverRaised(): void
    {
        foreach (ErrorCorrectionLevel::cases() as $level) {
            self::assertSame($level, QrCode::encode('1', new QrCodeOptions($level))->errorCorrection());
        }
        self::assertSame(ErrorCorrectionLevel::Medium, QrCode::encode('1')->errorCorrection());
        self::assertSame([7, 15, 25, 30], array_map(static fn (ErrorCorrectionLevel $l): int => $l->recoveryPercent(), ErrorCorrectionLevel::cases()));
    }

    public function testEveryMaskCanBeRequested(): void
    {
        $seen = [];
        for ($mask = 0; $mask < 8; $mask++) {
            $qr = QrCode::encode('https://example.com', new QrCodeOptions(mask: $mask));
            self::assertSame($mask, $qr->mask());
            $seen[] = json_encode($qr->matrix()->rows());
        }
        self::assertCount(8, array_unique($seen));
    }

    public function testAutomaticMaskHasTheLowestPenalty(): void
    {
        foreach (['01234567', 'HELLO WORLD', 'https://gouveatech.dev.br', str_repeat('mask ', 60)] as $data) {
            $chosen = QrCode::encode($data);
            $scores = [];
            for ($mask = 0; $mask < 8; $mask++) {
                $scores[$mask] = Penalty::score(QrCode::encode($data, new QrCodeOptions(mask: $mask))->matrix()->rows());
            }
            self::assertSame(min($scores), $scores[$chosen->mask()]);
            self::assertSame(array_search(min($scores), $scores, true), $chosen->mask(), 'a tie keeps the lower number');
        }
    }

    public function testFunctionPatterns(): void
    {
        $matrix = QrCode::encode('patterns', new QrCodeOptions(version: 7))->matrix();
        $size = $matrix->size();
        $finder = ['1111111', '1000001', '1011101', '1011101', '1011101', '1000001', '1111111'];
        foreach ([[0, 0], [$size - 7, 0], [0, $size - 7]] as [$left, $top]) {
            foreach ($finder as $dy => $line) {
                for ($dx = 0; $dx < 7; $dx++) {
                    self::assertSame($line[$dx] === '1', $matrix->isDark($left + $dx, $top + $dy));
                }
            }
        }
        for ($i = 8; $i < $size - 8; $i++) {
            self::assertSame($i % 2 === 0, $matrix->isDark($i, 6), "horizontal timing $i");
            self::assertSame($i % 2 === 0, $matrix->isDark(6, $i), "vertical timing $i");
        }
        self::assertTrue($matrix->isDark(8, $size - 8), 'dark module');
        // Alignment pattern centred at (22, 22) in version 7.
        self::assertTrue($matrix->isDark(22, 22));
        self::assertFalse($matrix->isDark(23, 22));
        self::assertTrue($matrix->isDark(24, 22));
    }

    public function testBuilderIsImmutable(): void
    {
        $base = QrCodeBuilder::create();
        $changed = $base->errorCorrection(ErrorCorrectionLevel::High)->version(5)->mask(2)->mode(EncodingMode::Byte)->eci(EciMode::None);

        self::assertNull($base->options()->version);
        $qr = $changed->encode('123');
        self::assertSame([5, ErrorCorrectionLevel::High, 2, EncodingMode::Byte, false], [$qr->version(), $qr->errorCorrection(), $qr->mask(), $qr->mode(), $qr->usesEci()]);
    }

    public function testDeterminism(): void
    {
        $first = QrCode::encode('same input');
        $second = QrCode::encode('same input');

        self::assertSame($first->matrix()->rows(), $second->matrix()->rows());
        self::assertSame($first->toSvg(), $second->toSvg());
        self::assertSame($first->toPng(), $second->toPng());
    }

    public function testInvalidOptions(): void
    {
        foreach ([[0, null], [41, null], [null, -1], [null, 8]] as [$version, $mask]) {
            try {
                new QrCodeOptions(version: $version, mask: $mask);
                self::fail('Expected a refusal.');
            } catch (InvalidOptionException) {
                $this->addToAssertionCount(1);
            }
        }
        foreach ([0, 41] as $version) {
            try {
                QrCode::capacity($version, ErrorCorrectionLevel::Low, EncodingMode::Byte);
                self::fail('Expected a refusal.');
            } catch (InvalidOptionException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
