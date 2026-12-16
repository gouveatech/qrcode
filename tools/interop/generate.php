<?php

/*
 * GouveaTech QR Code
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 *
 * Writes the symbols that tools/interop/decode.py reads back, plus manifest.json with the
 * expected bytes of each one. Development tool only.
 *
 * Usage: php tools/interop/generate.php <output-directory>
 */

declare(strict_types=1);

use GouveaTech\QrCode\EciMode;
use GouveaTech\QrCode\EncodingMode;
use GouveaTech\QrCode\ErrorCorrectionLevel;
use GouveaTech\QrCode\QrCode;
use GouveaTech\QrCode\QrCodeOptions;
use GouveaTech\QrCode\Renderer\PngRenderer;
use GouveaTech\QrCode\Renderer\SvgRenderer;
use GouveaTech\QrCode\Renderer\TextRenderer;

require __DIR__ . '/../../vendor/autoload.php';

$directory = $argv[1] ?? '';
if ($directory === '' || (!is_dir($directory) && !mkdir($directory, 0777, true))) {
    fwrite(STDERR, "Usage: php generate.php <output-directory>\n");
    exit(1);
}

$patterns = [
    'numeric' => '3141592653589793238462643383279502884197169399375105820974944592',
    'alphanumeric' => 'GOUVEATECH QR 2026 $%*+-./: ZYXWVU09',
    'byte' => 'GouveaTech qr_code ~!{}|[]?=&@#;\'"<>^`',
];
$repeat = static fn (string $pattern, int $length): string => substr(str_repeat($pattern, intdiv($length, strlen($pattern)) + 1), 0, $length);

$manifest = [];
$write = static function (string $name, string $group, string $data, QrCode $qr, string $format, string $document) use ($directory, &$manifest): void {
    $file = $name . '.' . $format;
    file_put_contents($directory . '/' . $file, $document);
    $manifest[] = ['file' => $file, 'group' => $group, 'data' => bin2hex($data), 'version' => $qr->version(), 'level' => $qr->errorCorrection()->value, 'mask' => $qr->mask()];
};

// Every version and level at full capacity, rotating the mode.
$modes = EncodingMode::cases();
for ($version = 1; $version <= 40; $version++) {
    foreach (ErrorCorrectionLevel::cases() as $i => $level) {
        $mode = $modes[($version + $i) % 3];
        $data = $repeat($patterns[$mode->value], QrCode::capacity($version, $level, $mode));
        $qr = QrCode::encode($data, new QrCodeOptions($level, $version));
        $write("full-$version-{$level->value}", 'capacity', $data, $qr, 'png', $qr->toPng(new PngRenderer(4)));
    }
}

// Every mask with every level.
foreach ([2, 7, 25] as $version) {
    foreach (ErrorCorrectionLevel::cases() as $level) {
        for ($mask = 0; $mask < 8; $mask++) {
            $data = "mask $mask level {$level->value}";
            $qr = QrCode::encode($data, new QrCodeOptions($level, $version, $mask));
            $write("mask-$version-{$level->value}-$mask", 'masks', $data, $qr, 'png', $qr->toPng(new PngRenderer(4)));
        }
    }
}

// Contents of the examples, text encodings and renderers.
$texts = [
    'url' => 'https://gouveatech.dev.br/?utm_source=qr&id=42',
    'plain' => 'Plain text, two words.',
    'utf8' => 'Ação, coração, çedilha, 東京, Ελληνικά, ✓ 🚀',
    'vcard' => "BEGIN:VCARD\r\nVERSION:3.0\r\nN:Silva;Ana\r\nFN:Ana Silva\r\nTEL:+5511999998888\r\nEMAIL:ana@example.com\r\nEND:VCARD\r\n",
    'wifi' => 'WIFI:T:WPA;S:Cafe\\;Centro;P:synthetic-pass-123;;',
    'product' => '7891234567895',
    'document' => 'DOC-2026-000123/A',
    'pix' => '00020126360014BR.GOV.BCB.PIX0114+55000000000005204000053039865802BR5907EXEMPLO6008SAOPAULO62070503***6304ABCD',
];
foreach ($texts as $name => $data) {
    foreach (ErrorCorrectionLevel::cases() as $level) {
        $qr = QrCode::encode($data, new QrCodeOptions($level));
        $write("$name-{$level->value}", 'contents', $data, $qr, 'png', $qr->toPng(new PngRenderer(5)));
    }
}

$utf8 = $texts['utf8'];
$qr = QrCode::encode($utf8, new QrCodeOptions(eci: EciMode::None));
$write('utf8-without-eci', 'encoding', $utf8, $qr, 'png', $qr->toPng(new PngRenderer(5)));
$qr = QrCode::encode('ascii declared as utf-8', new QrCodeOptions(eci: EciMode::Utf8));
$write('ascii-with-eci', 'encoding', 'ascii declared as utf-8', $qr, 'png', $qr->toPng(new PngRenderer(5)));
$binary = implode('', array_map(chr(...), range(0, 255)));
$qr = QrCode::encode($binary);
$write('binary', 'binary', $binary, $qr, 'png', $qr->toPng(new PngRenderer(5)));

foreach (['url', 'utf8', 'vcard'] as $name) {
    foreach ([1, 4] as $scale) {
        $qr = QrCode::encode($texts[$name]);
        $write("svg-$name-$scale", 'svg', $texts[$name], $qr, 'svg', $qr->toSvg(new SvgRenderer($scale * 3)));
    }
}
$long = $repeat($patterns['byte'], 900);
$qr = QrCode::encode($long);
$write('svg-long', 'svg', $long, $qr, 'svg', $qr->toSvg(new SvgRenderer(4)));

$qr = QrCode::encode($long);
$write('stored-png', 'png-without-zlib', $long, $qr, 'png', $qr->toPng(new PngRenderer(6, compress: false)));
$qr = QrCode::encode($texts['url']);
$write('colours', 'colours', $texts['url'], $qr, 'png', $qr->toPng(new PngRenderer(6, 4, '#0b3d91', '#fff4d6')));
$write('margin-1', 'colours', $texts['url'], $qr, 'png', $qr->toPng(new PngRenderer(6, 1)));
$write('text-blocks', 'text', $texts['url'], $qr, 'txt', $qr->toText());
$write('text-ascii', 'text', $texts['url'], $qr, 'txt', $qr->toText(new TextRenderer(ascii: true)));

file_put_contents($directory . '/manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
echo count($manifest), " symbols written\n";
