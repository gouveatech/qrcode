# Architecture

## Pipeline

```
data ─▶ Segment ─▶ Codewords::data ─▶ Codewords::interleave ─▶ MatrixBuilder ─▶ mask + Penalty ─▶ QrMatrix ─▶ Renderer
        mode, ECI   terminator, pad    blocks, Reed-Solomon      patterns, data     format bits
        version
```

## Public API (`GouveaTech\QrCode`)

| Type | Role |
|---|---|
| `QrCode` | `encode()`, `capacity()`, the finished immutable symbol, shortcuts to the renderers |
| `QrCodeOptions`, `QrCodeBuilder` | immutable options: error correction, version, mask, mode, ECI |
| `ErrorCorrectionLevel`, `EncodingMode`, `EciMode` | enums |
| `QrMatrix` | modules without the quiet zone |
| `Renderer\RendererInterface` | extension point: matrix in, string out |
| `Renderer\SvgRenderer`, `PngRenderer`, `TextRenderer`, `Color` | outputs; `ImageRenderer` holds the shared geometry and colour rules |
| `Exception\*` | all implement `QrCodeException` |

## Internal (`GouveaTech\QrCode\Internal`, not covered by semantic versioning)

| Class | Responsibility |
|---|---|
| `Tables` | codewords, error correction blocks and alignment positions per version |
| `Segment` | mode detection and validation, character count, capacity, bit stream, ECI |
| `Codewords` | terminator, pad codewords, block split and interleaving |
| `ReedSolomon` | GF(256) with 0x11D, generator polynomials, remainders |
| `Bch` | format information (15,5) and version information (18,6) |
| `MatrixBuilder` | finder, separator, timing, alignment, format and version areas, data placement, masks |
| `Penalty` | the four mask evaluation rules |

## Decisions

- **One segment per symbol.** Mixed-mode optimisation is left out rather than partly done.
- **The error correction level is never boosted.**
- **No global or static state**, so the library is safe in long running processes.
- **The symbol keeps modules, not data.**
- **PNG without extensions:** CRC-32 and Adler-32 come from `ext-hash`, always present; `ext-zlib` only improves compression.
- **Limits before work:** 7089 bytes of input, 8192 pixels of image side.
- **Cost:** a symbol builds at most 8 masked matrices; a version 40 symbol takes a few tenths of a second on a desktop CPU. Passing a fixed mask avoids the evaluation.
