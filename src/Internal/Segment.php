<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode\Internal;

use GouveaTech\QrCode\EciMode;
use GouveaTech\QrCode\EncodingMode;
use GouveaTech\QrCode\ErrorCorrectionLevel;
use GouveaTech\QrCode\Exception\InvalidDataException;

/**
 * The single data segment of a symbol: mode selection, capacity and bit stream.
 *
 * @internal
 */
final class Segment
{
    private const ALPHANUMERIC = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ $%*+-./:';
    private const MODE_INDICATOR = ['numeric' => '0001', 'alphanumeric' => '0010', 'byte' => '0100'];
    private const ECI_INDICATOR = '0111';
    private const ECI_UTF8 = 26;

    private function __construct(
        private readonly string $data,
        public readonly EncodingMode $mode,
        public readonly bool $eci,
    ) {
    }

    public static function create(#[\SensitiveParameter] string $data, ?EncodingMode $mode, EciMode $eci): self
    {
        if ($data === '') {
            throw new InvalidDataException('The data to encode is empty.');
        }
        $mode ??= self::detect($data);
        if ($mode === EncodingMode::Numeric && strspn($data, '0123456789') !== \strlen($data)) {
            throw new InvalidDataException('Numeric mode accepts digits 0-9 only.');
        }
        if ($mode === EncodingMode::Alphanumeric && strspn($data, self::ALPHANUMERIC) !== \strlen($data)) {
            throw new InvalidDataException('Alphanumeric mode accepts 0-9, A-Z, space and $ % * + - . / : only.');
        }

        return new self($data, $mode, $mode === EncodingMode::Byte && self::needsEci($data, $eci));
    }

    public static function detect(#[\SensitiveParameter] string $data): EncodingMode
    {
        if (strspn($data, '0123456789') === \strlen($data)) {
            return EncodingMode::Numeric;
        }

        return strspn($data, self::ALPHANUMERIC) === \strlen($data) ? EncodingMode::Alphanumeric : EncodingMode::Byte;
    }

    /** Width of the character count indicator. */
    public static function countBits(EncodingMode $mode, int $version): int
    {
        [$small, $medium, $large] = match ($mode) {
            EncodingMode::Numeric => [10, 12, 14],
            EncodingMode::Alphanumeric => [9, 11, 13],
            EncodingMode::Byte => [8, 16, 16],
        };

        return $version <= 9 ? $small : ($version <= 26 ? $medium : $large);
    }

    /** Largest number of characters (bytes in byte mode) that fits. */
    public static function capacity(int $version, ErrorCorrectionLevel $level, EncodingMode $mode, bool $eci): int
    {
        $countBits = self::countBits($mode, $version);
        $bits = Tables::dataCodewords($version, $level) * 8 - 4 - $countBits - ($eci ? 12 : 0);
        if ($bits < 0) {
            return 0;
        }
        $characters = match ($mode) {
            EncodingMode::Numeric => intdiv($bits, 10) * 3 + ($bits % 10 >= 7 ? 2 : ($bits % 10 >= 4 ? 1 : 0)),
            EncodingMode::Alphanumeric => intdiv($bits, 11) * 2 + ($bits % 11 >= 6 ? 1 : 0),
            EncodingMode::Byte => intdiv($bits, 8),
        };

        return min($characters, (1 << $countBits) - 1);
    }

    public function length(): int
    {
        return \strlen($this->data);
    }

    /** Header plus payload, as a string of "0" and "1". */
    public function bits(int $version): string
    {
        $bits = $this->eci ? self::ECI_INDICATOR . self::binary(self::ECI_UTF8, 8) : '';
        $bits .= self::MODE_INDICATOR[$this->mode->value];
        $bits .= self::binary(\strlen($this->data), self::countBits($this->mode, $version));

        return $bits . match ($this->mode) {
            EncodingMode::Numeric => $this->numericBits(),
            EncodingMode::Alphanumeric => $this->alphanumericBits(),
            EncodingMode::Byte => $this->byteBits(),
        };
    }

    public static function binary(int $value, int $width): string
    {
        return str_pad(decbin($value), $width, '0', STR_PAD_LEFT);
    }

    private static function needsEci(#[\SensitiveParameter] string $data, EciMode $eci): bool
    {
        if ($eci === EciMode::None) {
            return false;
        }
        $utf8 = preg_match('//u', $data) === 1;
        if ($eci === EciMode::Utf8) {
            if (!$utf8) {
                throw new InvalidDataException('The data is not well-formed UTF-8 and cannot be declared as UTF-8.');
            }

            return true;
        }

        return $utf8 && preg_match('/[\x80-\xFF]/', $data) === 1;
    }

    /** Groups of three digits take 10 bits; a remainder of two takes 7 and of one takes 4. */
    private function numericBits(): string
    {
        $bits = '';
        foreach (str_split($this->data, 3) as $group) {
            $bits .= self::binary((int) $group, \strlen($group) * 3 + 1);
        }

        return $bits;
    }

    /** Pairs take 11 bits (45 * first + second); a last single character takes 6. */
    private function alphanumericBits(): string
    {
        $bits = '';
        foreach (str_split($this->data, 2) as $pair) {
            $first = (int) strpos(self::ALPHANUMERIC, $pair[0]);
            $bits .= \strlen($pair) === 2
                ? self::binary($first * 45 + (int) strpos(self::ALPHANUMERIC, $pair[1]), 11)
                : self::binary($first, 6);
        }

        return $bits;
    }

    private function byteBits(): string
    {
        $bits = '';
        for ($i = 0, $length = \strlen($this->data); $i < $length; $i++) {
            $bits .= self::binary(\ord($this->data[$i]), 8);
        }

        return $bits;
    }
}
