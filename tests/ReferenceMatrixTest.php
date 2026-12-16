<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode\Tests;

use GouveaTech\QrCode\EncodingMode;
use GouveaTech\QrCode\ErrorCorrectionLevel;
use GouveaTech\QrCode\QrCode;
use GouveaTech\QrCode\QrCodeOptions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Module for module comparison with an independent encoder (segno), for every version, level
 * and mode, at full capacity and with padding. See tools/interop/reference_fixtures.py.
 */
final class ReferenceMatrixTest extends TestCase
{
    /**
     * @return iterable<string, array{int, list<array{pattern: string, length: int, version: int, level: string, mode: string, mask: int, eci: bool, sha256: string}>}>
     */
    public static function versions(): iterable
    {
        $byVersion = [];
        foreach (self::cases() as $case) {
            $byVersion[$case['version']][] = $case;
        }
        foreach ($byVersion as $version => $cases) {
            yield 'version ' . $version => [$version, $cases];
        }
    }

    /**
     * @param list<array{pattern: string, length: int, version: int, level: string, mode: string, mask: int, eci: bool, sha256: string}> $cases
     */
    #[DataProvider('versions')]
    public function testMatchesTheReferenceEncoder(int $version, array $cases): void
    {
        foreach ($cases as $case) {
            // In ECI cases the length counts characters, so the data is built by characters.
            $characters = preg_split('//u', $case['pattern'], -1, PREG_SPLIT_NO_EMPTY);
            self::assertIsArray($characters);
            $data = '';
            for ($i = 0; $i < $case['length']; $i++) {
                $data .= $characters[$i % \count($characters)];
            }
            $qr = QrCode::encode($data, new QrCodeOptions(
                ErrorCorrectionLevel::from($case['level']),
                $version,
                $case['mask'],
                EncodingMode::from($case['mode']),
            ));
            $text = '';
            foreach ($qr->matrix()->rows() as $row) {
                $text .= implode('', array_map(static fn (bool $dark): string => $dark ? '1' : '0', $row)) . "\n";
            }
            $label = sprintf('%d-%s %s mask %d length %d', $version, $case['level'], $case['mode'], $case['mask'], $case['length']);
            self::assertSame($case['sha256'], hash('sha256', $text), $label);
            self::assertSame($case['eci'], $qr->usesEci(), $label);
        }
    }

    public function testTheFixtureCoversEveryVersionLevelModeAndMask(): void
    {
        $seen = [];
        $masks = [];
        foreach (self::cases() as $case) {
            $seen[$case['version'] . $case['level'] . $case['mode']] = true;
            $masks[$case['mask']] = true;
        }
        self::assertCount(40 * 4 * 3, $seen);
        self::assertCount(8, $masks);
    }

    /**
     * @return list<array{pattern: string, length: int, version: int, level: string, mode: string, mask: int, eci: bool, sha256: string}>
     */
    private static function cases(): array
    {
        $json = json_decode((string) file_get_contents(__DIR__ . '/fixtures/reference-matrices.json'), true, 16, JSON_THROW_ON_ERROR);
        \assert(\is_array($json) && \is_array($json['cases']));

        /** @var list<array{pattern: string, length: int, version: int, level: string, mode: string, mask: int, eci: bool, sha256: string}> */
        return $json['cases'];
    }
}
