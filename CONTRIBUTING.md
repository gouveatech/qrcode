# Contributing

Thank you for helping improve GouveaTech QR Code. Issues and pull requests are welcome, in English or Portuguese.

## Ground rules

- **No runtime dependencies.** The library must keep running on the PHP core (8.1+).
- **No copied code** from other QR libraries, whatever their license.
- **Prove interoperability.** A change to encoding or rendering needs the reference matrices and the decoder run below; a symbol that looks right is not evidence.
- **Synthetic data only** in tests and examples.

## Development

```bash
composer install
composer test       # PHPUnit, including every README snippet and examples/ file
composer analyse    # PHPStan, level max, no baseline
php tests/run-examples.php
```

Interoperability tools (Python 3, development only; ZBar needs `libzbar0` on Linux):

```bash
pip install -r tools/interop/requirements.txt
php tools/interop/generate.php build/interop && python tools/interop/decode.py build/interop
python tools/interop/reference_fixtures.py   # regenerates tests/fixtures/reference-matrices.json
```

Every PHP block in the READMEs that starts with `<?php` is executed by `tests/DocumentationTest.php`, and its output must match the `text` block right after it. Update both READMEs together.

## Pull requests

1. Add a test for every behavior change. A bug fix starts with a test that fails without it.
2. Run `composer test` and `composer analyse`.
3. Update `README.md`, `README.pt-BR.md` and `CHANGELOG.md`.

By contributing, you agree that your contributions are licensed under the MIT License of this project.
