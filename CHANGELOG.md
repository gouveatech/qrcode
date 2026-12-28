# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project follows
[Semantic Versioning](https://semver.org/). Before 1.0, a minor version may change the API.

## [0.2.0] - 2026-12-28

- Apply the approved GouveaTech source-available license terms. The published `v0.1.0` release remains under MIT.
- Update installation guidance to select the source-available series.
- No PHP API or runtime requirements changed.

## [0.1.0] - 2026-12-16

First public pre-release.

### Added

- QR Code Model 2 encoder: versions 1 to 40, error correction L, M, Q and H, numeric,
  alphanumeric and byte modes, UTF-8 ECI, masks 0 to 7, automatic or explicit version, mask and mode.
- `QrCode`, `QrCodeOptions`, `QrCodeBuilder`, `QrMatrix`, `QrCode::capacity()`.
- `SvgRenderer`, `PngRenderer` (no GD or Imagick; zlib optional), `TextRenderer` and
  `RendererInterface`.
- Exceptions implementing `QrCodeException`.

### Security

- Input and image sizes are bounded; colours accept only `#rgb` and `#rrggbb`; output never
  contains the encoded data as text; exception messages never contain it.

[0.1.0]: https://github.com/gouveatech/qrcode/releases/tag/v0.1.0
