# References

Consulted on 2026-12-16.

## Specification

| Item | Source |
|---|---|
| The standard for QR Code | ISO/IEC 18004:2024, fourth edition, published 2024-08, replacing ISO/IEC 18004:2015. https://www.iso.org/standard/83389.html |

**The text of the standard is paid and was not consulted for this release.** The algorithms and tables were written from the publicly known description of ISO/IEC 18004 and then verified against the independent sources below. No conformance to the standard is claimed or certified.

## Verification sources

| What it verifies | Source |
|---|---|
| Numeric, alphanumeric and byte capacities of versions 1 to 40 at L, M, Q and H (160 rows, no difference) | DENSO WAVE INCORPORATED, the inventor of QR Code: "Information capacity and versions of QR Code", https://www.qrcode.com/en/about/version.html |
| Complete module matrices (block tables, Reed-Solomon, interleaving, function patterns, format and version information, placement, masks) | segno 1.6.6 (BSD licence) and python-qrcode 8.3 (BSD licence), used only as black boxes through `tools/interop/reference_fixtures.py` |
| Decodability | ZXing-C++ 3.2.2 and ZBar through pyzbar 0.1.9, used only by `tools/interop/decode.py` |
| SVG rendering | resvg through resvg_py 0.5.0 |
| Data codewords of "01234567" (1-M) | The worked example of ISO/IEC 18004, as widely reproduced |
| Data codewords of "HELLO WORLD" (1-M) | The widely published tutorial example |

No code was copied from these or other libraries. The tables of codewords, blocks and alignment positions are parameters of the standard.

### A difference found between reference encoders

When the terminator already ends on a byte boundary, segno 1.6.6 adds one `0x00` codeword before the pad codewords. The standard pads with zero bits only to reach a byte boundary, and python-qrcode agrees with this library. In those cases (258 of the 837 fixtures) the reference is python-qrcode. Both outputs decode to the same data.

## Other formats

| Item | Source |
|---|---|
| ECI assignment 000026 is UTF-8 | AIM Extended Channel Interpretations register, as used by ISO/IEC 18004 |
| PNG chunks, CRC-32 | W3C, Portable Network Graphics (PNG) Specification |
| zlib stream, stored deflate blocks, Adler-32 | RFC 1950, RFC 1951 |
| SVG | W3C, Scalable Vector Graphics 1.1 |
| Contrast ratio used as a readability guard | W3C, WCAG 2.1, relative luminance and contrast ratio |
| `WIFI:` and vCard texts in the examples | De facto reader convention and RFC 2426; they are not part of the QR specification |

## Interpretation choices

- **Mask penalty, finder-like pattern:** one 1:1:3:1:1 sequence counts 40 points once if it has four light modules before or after; the area outside the symbol counts as light. Other implementations read this rule differently and may select another mask. Every mask produces a valid symbol.
- **Mask ties:** the lowest mask number wins.

---

## Referências (pt-BR)

O texto da ISO/IEC 18004:2024 é pago e **não foi consultado** nesta versão. Os algoritmos e tabelas seguem a descrição pública da norma e foram verificados contra as tabelas de capacidade da DENSO WAVE, dois codificadores independentes (matrizes idênticas) e dois leitores independentes. Não se declara conformidade certificada. "QR Code" é marca registrada da DENSO WAVE INCORPORATED.
