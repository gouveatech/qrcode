#!/usr/bin/env python3
# GouveaTech QR Code
# Copyright (c) 2026 Angelo Gouvêa
# SPDX-License-Identifier: MIT
"""Decodes the symbols of generate.php with two independent readers: ZXing-C++ and ZBar.

PNG files are read as written; SVG files are rasterized with resvg; terminal text is turned
back into pixels. ZXing-C++ must return exactly the encoded bytes for every symbol. ZBar must
do the same, except for arbitrary binary data, which its API converts to text.

Development tool only. Usage: python decode.py <directory>
"""

import collections
import io
import json
import pathlib
import sys
from importlib.metadata import version

import resvg_py
import zxingcpp
from PIL import Image
from pyzbar import pyzbar


def text_image(text, ascii_art, scale=6):
    lines = text.rstrip("\n").split("\n")
    rows = []
    for line in lines:
        if ascii_art:
            rows.append([line[i] == "#" for i in range(0, len(line), 2)])
        else:
            rows.append([c in "▀█" for c in line])
            rows.append([c in "▄█" for c in line])
    width = len(rows[0])
    image = Image.new("L", (width, len(rows)), 255)
    image.putdata([0 if dark else 255 for row in rows for dark in row])
    return image.resize((width * scale, len(rows) * scale), Image.NEAREST)


def load(path):
    if path.suffix == ".png":
        return Image.open(path).convert("L")
    if path.suffix == ".svg":
        png = bytes(resvg_py.svg_to_bytes(svg_string=path.read_text(encoding="utf-8")))
        return Image.open(io.BytesIO(png)).convert("L")
    return text_image(path.read_text(encoding="utf-8"), path.stem == "text-ascii")


def main():
    directory = pathlib.Path(sys.argv[1])
    manifest = json.loads((directory / "manifest.json").read_text(encoding="utf-8"))
    totals = collections.Counter()
    zbar_ok = collections.Counter()
    zxing_ok = collections.Counter()
    failures = []
    for entry in manifest:
        expected = bytes.fromhex(entry["data"])
        image = load(directory / entry["file"])
        group = entry["group"]
        totals[group] += 1

        result = zxingcpp.read_barcode(image, formats=zxingcpp.BarcodeFormat.QRCode)
        if result is not None and bytes(result.bytes) == expected:
            zxing_ok[group] += 1
        else:
            failures.append(f"zxing-cpp: {entry['file']}")

        results = pyzbar.decode(image, symbols=[pyzbar.ZBarSymbol.QRCODE])
        if len(results) == 1 and results[0].data == expected:
            zbar_ok[group] += 1
        elif group != "binary":
            got = results[0].data[:40] if results else None
            failures.append(f"zbar: {entry['file']} -> {got!r}")

    print(f"zxing-cpp {version('zxing-cpp')}, ZBar via pyzbar {version('pyzbar')}, resvg_py {version('resvg_py')}")
    print(f"{'group':18}{'symbols':>8}{'zxing-cpp':>11}{'zbar':>6}")
    for group, total in totals.items():
        print(f"{group:18}{total:>8}{zxing_ok[group]:>11}{zbar_ok[group]:>6}")
    print(f"{'total':18}{sum(totals.values()):>8}{sum(zxing_ok.values()):>11}{sum(zbar_ok.values()):>6}")
    for failure in failures:
        print("FAIL", failure)
    return 1 if failures else 0


if __name__ == "__main__":
    sys.exit(main())
