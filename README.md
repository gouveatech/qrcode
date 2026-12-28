# GouveaTech QR Code

[![CI](https://github.com/gouveatech/qrcode/actions/workflows/ci.yml/badge.svg)](https://github.com/gouveatech/qrcode/actions/workflows/ci.yml)
[![License: source-available](https://img.shields.io/badge/license-source--available-orange.svg)](LICENSE)

A lightweight, framework-agnostic PHP QR Code generation library with configurable error correction, automatic version selection, SVG and PNG output, and zero runtime package dependencies.

[Leia em português](README.pt-BR.md)

- PHP 8.1 to 8.5. No runtime package. The encoder and the SVG output need only the PHP core; PNG needs neither GD nor Imagick.
- QR Code Model 2, versions 1 to 40, levels L, M, Q and H, numeric, alphanumeric and byte modes, UTF-8 with ECI, all eight masks.
- Checked module for module against independent encoders and decoded by two independent readers (see [Interoperability](#interoperability)).

> **Status:** 0.1.x is a pre-release. The API may still change before 1.0.

## Installation

```bash
composer require gouveatech/qrcode:^0.2.0
```

## Quick start

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\QrCode\QrCode;

$qr = QrCode::encode('https://gouveatech.dev.br');

$svg = $qr->toSvg();   // a standalone <svg> document
$png = $qr->toPng();   // the bytes of a PNG file

echo $qr->version(), ' ', $qr->errorCorrection()->value, ' ', $qr->mode()->value, ' ', $qr->matrix()->size(), "\n";
echo substr($svg, 0, 4), ' ', substr($png, 1, 3), "\n";
```

```text
2 M byte 25
<svg PNG
```

The library returns strings; saving or sending them is up to the application (`Content-Type: image/svg+xml` or `image/png`). It encodes text: it never opens, resolves or validates a URL.

## Options

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\QrCode\ErrorCorrectionLevel;
use GouveaTech\QrCode\QrCode;
use GouveaTech\QrCode\QrCodeOptions;

$qr = QrCode::encode('ORDER 4815', new QrCodeOptions(
    errorCorrection: ErrorCorrectionLevel::High,
    version: 4,   // null: the smallest that fits
    mask: 3,      // null: the one with the lowest penalty
));

printf("version %d, level %s, mask %d, %s\n", $qr->version(), $qr->errorCorrection()->value, $qr->mask(), $qr->mode()->value);
```

```text
version 4, level H, mask 3, alphanumeric
```

The same settings with the immutable builder:

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\QrCode\EncodingMode;
use GouveaTech\QrCode\ErrorCorrectionLevel;
use GouveaTech\QrCode\QrCodeBuilder;

$labels = QrCodeBuilder::create()->errorCorrection(ErrorCorrectionLevel::Quartile)->mode(EncodingMode::Byte);

echo $labels->encode('1234567890')->mode()->value, "\n";
```

```text
byte
```

| Level | Recoverable codewords (approximately) | Typical use |
|---|---|---|
| `Low` (L) | 7% | screens, long content |
| `Medium` (M), default | 15% | general use |
| `Quartile` (Q) | 25% | printed material that may get damaged |
| `High` (H) | 30% | harsh environments; holds the least |

The requested level is used exactly: it is never silently raised or lowered.

## Modes and UTF-8

One symbol has one data segment, so one mode for the whole content. The mode is chosen as follows:

| Content | Mode |
|---|---|
| only `0-9` | numeric |
| only `0-9 A-Z`, space and `$ % * + - . / :` | alphanumeric |
| anything else (lowercase, accents, binary) | byte |

**Segment optimisation is not implemented:** a long number inside a lowercase text is encoded in byte mode with the rest.

In byte mode, when the data is well-formed UTF-8 with non-ASCII characters, an ECI header (assignment 26) declares UTF-8. `EciMode::Utf8` declares it always, `EciMode::None` never. Very old readers may ignore ECI; without it, most phone readers guess UTF-8.

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\QrCode\EciMode;
use GouveaTech\QrCode\QrCode;
use GouveaTech\QrCode\QrCodeOptions;

var_export(QrCode::encode('café')->usesEci());
echo "\n";
var_export(QrCode::encode('café', new QrCodeOptions(eci: EciMode::None))->usesEci());
echo "\n";
```

```text
true
false
```

## Rendering

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\QrCode\QrCode;
use GouveaTech\QrCode\Renderer\PngRenderer;
use GouveaTech\QrCode\Renderer\SvgRenderer;

$qr = QrCode::encode('colours and sizes');

$svg = new SvgRenderer(scale: 6, margin: 4, foreground: '#0b3d91', background: '#fff4d6');
$png = new PngRenderer(scale: 10);

echo $svg->pixelSize($qr->matrix()), ' ', $png->pixelSize($qr->matrix()), "\n";
echo strlen($qr->toSvg($svg)) > 0 && strlen($qr->toPng($png)) > 0 ? "ok\n" : "empty\n";
```

```text
198 330
ok
```

| Setting | Default | Limits |
|---|---|---|
| `scale` (pixels per module) | 8 | 1 to 100 |
| `margin` (quiet zone, modules) | 4 | 0 to 100 |
| `foreground`, `background` | `#000000`, `#ffffff` | `#rgb` or `#rrggbb` |
| image side | | at most 8192 pixels (`RenderException`) |

The specification requires a quiet zone of four modules; lower it only if the surrounding page already provides it. The modules must be darker than the background with a contrast of at least 3:1, otherwise `InvalidOptionException` is thrown. This refuses obviously unreadable or inverted symbols; it does not replace testing your printer and cameras.

**PNG** is written by the library (1 bit per pixel, two colour palette). With `ext-zlib` the image data is compressed; without it, or with `compress: false`, it is stored uncompressed: the same image, a larger file. **SVG** contains one rectangle and one path, with numbers and the two validated colours only; the encoded data never appears in it. Logos and decorative module shapes are not supported.

### Terminal

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\QrCode\QrCode;
use GouveaTech\QrCode\Renderer\TextRenderer;

echo substr_count(QrCode::encode('42')->toText(), "\n"), " lines of half blocks\n";
echo substr_count(QrCode::encode('42')->toText(new TextRenderer(margin: 2, ascii: true)), "\n"), " lines of ## characters\n";
```

```text
15 lines of half blocks
25 lines of ## characters
```

On a terminal with a dark background use `new TextRenderer(invert: true)`, so the symbol keeps dark modules on a light field.

### Your own renderer

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\QrCode\QrCode;
use GouveaTech\QrCode\QrMatrix;
use GouveaTech\QrCode\Renderer\RendererInterface;

$counter = new class () implements RendererInterface {
    public function render(QrMatrix $matrix): string
    {
        $dark = 0;
        foreach ($matrix->rows() as $row) {
            $dark += count(array_filter($row));
        }

        return sprintf('%d x %d, %d dark modules', $matrix->size(), $matrix->size(), $dark);
    }
};

echo QrCode::encode('custom')->render($counter), "\n";
```

```text
21 x 21, 222 dark modules
```

`$qr->matrix()->isDark($x, $y)` gives each module; the matrix does not include the quiet zone.

## Capacity

Characters that fit (bytes in byte mode). The full table for any version is available from `QrCode::capacity()`.

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\QrCode\EncodingMode;
use GouveaTech\QrCode\ErrorCorrectionLevel;
use GouveaTech\QrCode\QrCode;

foreach ([1, 10, 25, 40] as $version) {
    foreach (ErrorCorrectionLevel::cases() as $level) {
        printf(
            "%2d-%s  numeric %4d  alphanumeric %4d  byte %4d\n",
            $version,
            $level->value,
            QrCode::capacity($version, $level, EncodingMode::Numeric),
            QrCode::capacity($version, $level, EncodingMode::Alphanumeric),
            QrCode::capacity($version, $level, EncodingMode::Byte),
        );
    }
}
```

```text
 1-L  numeric   41  alphanumeric   25  byte   17
 1-M  numeric   34  alphanumeric   20  byte   14
 1-Q  numeric   27  alphanumeric   16  byte   11
 1-H  numeric   17  alphanumeric   10  byte    7
10-L  numeric  652  alphanumeric  395  byte  271
10-M  numeric  513  alphanumeric  311  byte  213
10-Q  numeric  364  alphanumeric  221  byte  151
10-H  numeric  288  alphanumeric  174  byte  119
25-L  numeric 3057  alphanumeric 1853  byte 1273
25-M  numeric 2395  alphanumeric 1451  byte  997
25-Q  numeric 1718  alphanumeric 1041  byte  715
25-H  numeric 1286  alphanumeric  779  byte  535
40-L  numeric 7089  alphanumeric 4296  byte 2953
40-M  numeric 5596  alphanumeric 3391  byte 2331
40-Q  numeric 3993  alphanumeric 2420  byte 1663
40-H  numeric 3057  alphanumeric 1852  byte 1273
```

With the UTF-8 header the byte capacity is one or two bytes smaller (`capacity(..., eci: true)`). Large versions have small modules: print them large enough for the camera.

## Errors

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\QrCode\Exception\QrCodeException;
use GouveaTech\QrCode\QrCode;

try {
    QrCode::encode(str_repeat('x', 3000));
} catch (QrCodeException $exception) {
    echo basename(str_replace('\\', '/', $exception::class)), ': ', $exception->getMessage(), "\n";
}
```

```text
CapacityExceededException: The data does not fit in any version with this error correction level.
```

| Exception | When |
|---|---|
| `InvalidDataException` | empty data, or data that does not suit the requested mode or ECI policy |
| `CapacityExceededException` | the data does not fit |
| `InvalidOptionException` | version, mask, scale, margin or colour out of range |
| `RenderException` | the image would exceed 8192 pixels |

All implement `QrCodeException`. Messages never contain the data.

## Use cases

Runnable files in [`examples/`](examples): URL, plain and UTF-8 text, vCard contact, Wi-Fi configuration, product and document identifiers, and a Pix "copy and paste" string.

The Pix example only draws a string that **something else already built**. This library does not build or validate BR Code, does not check keys or amounts and does not talk to banks: a readable QR Code says nothing about a payment being genuine.

## Interoperability

Results of 2026-12-16, repeated in CI ([`tools/interop/`](tools/interop)):

| Check | Tool | Result |
|---|---|---|
| Module for module, versions 1 to 40, four levels, three modes, full and padded, eight masks, ECI | segno 1.6.6 and python-qrcode 8.3 | 837 of 837 identical |
| Capacities of versions 1 to 40 | DENSO WAVE version tables | 160 of 160 rows identical |
| Decoding PNG, SVG and terminal text, exact bytes | ZXing-C++ 3.2.2 | 303 of 303 |
| Same symbols | ZBar (pyzbar 0.1.9) | 302 of 303 |

The one symbol ZBar does not return byte for byte holds arbitrary binary data, which its interface converts to text. Those readers are development tools, not dependencies. Scanning from paper or screen with phone cameras has not been part of these tests.

## Limitations

- No Kanji mode, Micro QR, rMQR, Structured Append, FNC1/GS1 or ECI other than UTF-8.
- One segment per symbol (no mixed-mode optimisation).
- Automatic mask choice follows our reading of the penalty rules; other generators may pick another mask for the same data. Both symbols are valid.
- No decoding, no logos, no rounded or coloured module shapes, no transparency.

## Security and privacy

No network, file, process, log or telemetry. Input is bounded (7089 bytes) before any work, output images are bounded (8192 pixels per side). The symbol object does not keep the data as text. Do not treat the content of a scanned code as trusted. See [SECURITY.md](SECURITY.md).

## References

Sources, versions and design notes: [docs/REFERENCES.md](docs/REFERENCES.md) and [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md). "QR Code" is a registered trademark of DENSO WAVE INCORPORATED. This project is not affiliated with DENSO WAVE or ISO.

## License

Version `0.2.0` is source-available under the MIT License, Commons Clause 1.0 and GouveaTech Commercial Integration and Attribution Addendum 1.0. It permits free use, study, modification, redistribution and integration into commercial software and paid SaaS products with substantial independent functionality, including where QR Code contributes substantially to product value. Selling or hosting QR Code itself, or a substantially equivalent renamed or mechanically modified package, remains restricted. Preserve original notices and identify authorship accurately. The published `v0.1.0` release remains under its original MIT terms. This is not an OSI-approved Open Source license. See [LICENSE](LICENSE).
