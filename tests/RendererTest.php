<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\QrCode\Tests;

use GouveaTech\QrCode\Exception\InvalidOptionException;
use GouveaTech\QrCode\Exception\RenderException;
use GouveaTech\QrCode\QrCode;
use GouveaTech\QrCode\QrCodeOptions;
use GouveaTech\QrCode\QrMatrix;
use GouveaTech\QrCode\Renderer\Color;
use GouveaTech\QrCode\Renderer\PngRenderer;
use GouveaTech\QrCode\Renderer\RendererInterface;
use GouveaTech\QrCode\Renderer\SvgRenderer;
use GouveaTech\QrCode\Renderer\TextRenderer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RendererTest extends TestCase
{
    public function testSvgIsWellFormedAndDrawsTheMatrix(): void
    {
        $qr = QrCode::encode('https://example.com/<script>alert(1)</script>&"');
        $svg = $qr->toSvg(new SvgRenderer(3, 2, '#102030', '#eee'));

        $document = new \DOMDocument();
        self::assertTrue($document->loadXML($svg, LIBXML_NONET));
        $root = $document->documentElement;
        self::assertNotNull($root);
        self::assertSame('http://www.w3.org/2000/svg', $root->namespaceURI);
        $side = $qr->matrix()->size() + 4;
        self::assertSame((string) ($side * 3), $root->getAttribute('width'));
        self::assertSame("0 0 $side $side", $root->getAttribute('viewBox'));
        self::assertStringNotContainsString('script', $svg);
        self::assertStringNotContainsString('example', $svg);
        self::assertStringNotContainsString('href', $svg);

        $rect = $document->getElementsByTagName('rect')->item(0);
        $path = $document->getElementsByTagName('path')->item(0);
        self::assertNotNull($rect);
        self::assertNotNull($path);
        self::assertSame('#eeeeee', $rect->getAttribute('fill'));
        self::assertSame('#102030', $path->getAttribute('fill'));

        $drawn = array_fill(0, $side, array_fill(0, $side, false));
        self::assertSame(1, preg_match('/\A(M\d+ \d+h\d+v1h-\d+z)+\z/', $path->getAttribute('d')));
        preg_match_all('/M(\d+) (\d+)h(\d+)/', $path->getAttribute('d'), $runs, PREG_SET_ORDER);
        foreach ($runs as $run) {
            for ($i = 0; $i < (int) $run[3]; $i++) {
                $drawn[(int) $run[2]][(int) $run[1] + $i] = true;
            }
        }
        self::assertSame(self::withMargin($qr->matrix(), 2), $drawn);
    }

    /**
     * @return iterable<string, array{int, int, bool, int}>
     */
    public static function pngSettings(): iterable
    {
        yield 'defaults' => [8, 4, true, 1];
        yield 'scale one, no margin' => [1, 0, true, 1];
        yield 'odd width' => [3, 1, true, 5];
        yield 'uncompressed' => [2, 4, false, 1];
        yield 'uncompressed, several deflate blocks' => [8, 4, false, 40];
    }

    #[DataProvider('pngSettings')]
    public function testPngIsValidAndDrawsTheMatrix(int $scale, int $margin, bool $compress, int $version): void
    {
        $qr = QrCode::encode('PNG CHECK', new QrCodeOptions(version: $version));
        $png = $qr->toPng(new PngRenderer($scale, $margin, '#000', '#ffffff', $compress));
        [$width, $pixels] = self::decodePng($png);

        self::assertSame(($qr->matrix()->size() + 2 * $margin) * $scale, $width);
        $expected = [];
        foreach (self::withMargin($qr->matrix(), $margin) as $row) {
            $line = '';
            foreach ($row as $dark) {
                $line .= str_repeat($dark ? '1' : '0', $scale);
            }
            for ($i = 0; $i < $scale; $i++) {
                $expected[] = $line;
            }
        }
        self::assertSame($expected, $pixels);
        if (!$compress) {
            self::assertGreaterThan(intdiv($width, 8) * $width, \strlen($png));
        }
    }

    public function testPngColours(): void
    {
        $png = QrCode::encode('1')->toPng(new PngRenderer(1, 0, '#112233', '#FFEEDD'));

        self::assertStringContainsString('PLTE' . "\xFF\xEE\xDD\x11\x22\x33", $png);
    }

    public function testText(): void
    {
        $matrix = new QrMatrix([[true, false], [false, true]]);

        self::assertSame("\u{2580}\u{2584}\n", (new TextRenderer(0))->render($matrix));
        self::assertSame("\u{2584}\u{2580}\n", (new TextRenderer(0, invert: true))->render($matrix));
        self::assertSame("##  \n  ##\n", (new TextRenderer(0, ascii: true))->render($matrix));
        self::assertSame("      \n  ##  \n      \n", (new TextRenderer(1, ascii: true))->render(new QrMatrix([[true]])));
        self::assertSame(15, substr_count(QrCode::encode('1')->toText(), "\n"));
    }

    public function testCustomRenderer(): void
    {
        $renderer = new class () implements RendererInterface {
            public function render(QrMatrix $matrix): string
            {
                return (string) $matrix->size();
            }
        };

        self::assertSame('21', QrCode::encode('1')->render($renderer));
    }

    public function testColourSyntax(): void
    {
        self::assertSame('#aabbcc', Color::hex('#AbC')->toHex());

        $refused = ['', 'red', 'abc', '#ab', '#abcd', '#abcdeg', "#000000\n", '#000" onload="x', 'url(#a)', '#000;fill:url(http://x)'];
        foreach ($refused as $value) {
            try {
                Color::hex($value);
                self::fail("accepted $value");
            } catch (InvalidOptionException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testContrastAndPolarity(): void
    {
        new SvgRenderer(foreground: '#005', background: '#ffd');
        foreach ([['#fff', '#000'], ['#000', '#000'], ['#777', '#999'], ['#ffff00', '#ffffff']] as [$foreground, $background]) {
            try {
                new SvgRenderer(foreground: $foreground, background: $background);
                self::fail("accepted $foreground on $background");
            } catch (InvalidOptionException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testDimensionLimits(): void
    {
        foreach ([[0, 4], [101, 4], [1, -1], [1, 101]] as [$scale, $margin]) {
            try {
                new PngRenderer($scale, $margin);
                self::fail('Expected a refusal.');
            } catch (InvalidOptionException) {
                $this->addToAssertionCount(1);
            }
        }
        try {
            new TextRenderer(-1);
            self::fail('Expected a refusal.');
        } catch (InvalidOptionException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(RenderException::class);
        QrCode::encode('1', new QrCodeOptions(version: 40))->toPng(new PngRenderer(100));
    }

    public function testMatrixAccess(): void
    {
        $matrix = QrCode::encode('1')->matrix();
        self::assertTrue($matrix->isDark(0, 0));

        foreach ([[-1, 0], [0, 21]] as [$x, $y]) {
            try {
                $matrix->isDark($x, $y);
                self::fail('Expected a refusal.');
            } catch (InvalidOptionException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->expectException(InvalidOptionException::class);
        new QrMatrix([[true, false]]);
    }

    /**
     * @return list<list<bool>>
     */
    private static function withMargin(QrMatrix $matrix, int $margin): array
    {
        $side = $matrix->size() + 2 * $margin;
        $rows = [];
        for ($y = 0; $y < $side; $y++) {
            $row = [];
            for ($x = 0; $x < $side; $x++) {
                $inside = $x >= $margin && $y >= $margin && $x < $side - $margin && $y < $side - $margin;
                $row[] = $inside && $matrix->isDark($x - $margin, $y - $margin);
            }
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Reads a 1-bit palette PNG, checking the signature, every CRC and the zlib stream.
     *
     * @return array{int, list<string>} width and the pixel rows as palette indexes
     */
    private static function decodePng(string $png): array
    {
        self::assertSame("\x89PNG\r\n\x1a\n", substr($png, 0, 8));
        $offset = 8;
        $chunks = [];
        while ($offset < \strlen($png)) {
            $length = self::uint32($png, $offset);
            $body = substr($png, $offset + 4, 4 + $length);
            self::assertSame(hash('crc32b', $body, true), substr($png, $offset + 8 + $length, 4));
            $chunks[substr($body, 0, 4)] = substr($body, 4);
            $offset += 12 + $length;
        }
        self::assertSame(['IHDR', 'PLTE', 'IDAT', 'IEND'], array_keys($chunks));
        $width = self::uint32($chunks['IHDR'], 0);
        self::assertSame($width, self::uint32($chunks['IHDR'], 4));
        self::assertSame("\x01\x03\x00\x00\x00", substr($chunks['IHDR'], 8));

        $data = gzuncompress($chunks['IDAT']);
        self::assertIsString($data);
        $stride = max(1, 1 + intdiv($width + 7, 8));
        self::assertSame($stride * $width, \strlen($data));
        $rows = [];
        foreach (str_split($data, $stride) as $line) {
            self::assertSame("\x00", $line[0]);
            $bits = '';
            for ($i = 1; $i < $stride; $i++) {
                $bits .= sprintf('%08b', \ord($line[$i]));
            }
            $rows[] = substr($bits, 0, $width);
        }

        return [$width, $rows];
    }

    private static function uint32(string $data, int $offset): int
    {
        return (int) hexdec(bin2hex(substr($data, $offset, 4)));
    }
}
