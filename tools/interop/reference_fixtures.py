#!/usr/bin/env python3
# GouveaTech QR Code
# Copyright (c) 2026 Angelo Gouvêa
# SPDX-License-Identifier: MIT
"""Builds tests/fixtures/reference-matrices.json with independent encoders.

Every case records the SHA-256 of the module matrix that independent encoders produce for the
same data, version, error correction level, mode and mask. The PHPUnit suite then compares this
library against it without needing Python. Capacities are confirmed with segno: the full case
must fit and one more character must overflow.

Cases without ECI are built with both segno and python-qrcode. They must agree, except where
segno adds a 0x00 codeword before the pad codewords although the terminator already ends on a
byte boundary (ISO/IEC 18004 only pads an unaligned bit stream); python-qrcode is the reference
there. Cases with ECI use segno alone, as python-qrcode has no ECI support.

Development tool only. Usage: python reference_fixtures.py
"""

import hashlib
import json
import pathlib
import subprocess

import qrcode
import segno
from qrcode import util

ROOT = pathlib.Path(__file__).resolve().parents[2]
TARGET = ROOT / "tests" / "fixtures" / "reference-matrices.json"
LEVELS = ["L", "M", "Q", "H"]
PATTERNS = {
    "numeric": "3141592653589793238462643383279502884197169399375105820974944592",
    "alphanumeric": "GOUVEATECH QR 2026 $%*+-./: ZYXWVU09",
    "byte": "GouveaTech qr_code ~!{}|[]?=&@#;'\"<>^`",
}
UTF8_PATTERN = "Ação, café, 東京 ✓ R$ 9,90; "


def repeated(pattern, length):
    return (pattern * (length // len(pattern) + 1))[:length]


def digest(matrix):
    text = "".join("".join("1" if module else "0" for module in row) + "\n" for row in matrix)
    return hashlib.sha256(text.encode()).hexdigest()


QRCODE_LEVEL = {"L": qrcode.constants.ERROR_CORRECT_L, "M": qrcode.constants.ERROR_CORRECT_M,
                "Q": qrcode.constants.ERROR_CORRECT_Q, "H": qrcode.constants.ERROR_CORRECT_H}
QRCODE_MODE = {"numeric": util.MODE_NUMBER, "alphanumeric": util.MODE_ALPHA_NUM, "byte": util.MODE_8BIT_BYTE}


def second_opinion(data, version, level, mode, mask):
    symbol = qrcode.QRCode(version=version, error_correction=QRCODE_LEVEL[level], border=0, mask_pattern=mask)
    symbol.add_data(util.QRData(data.encode("ascii"), mode=QRCODE_MODE[mode]), optimize=0)
    symbol.make(fit=False)
    return symbol.get_matrix()


def extra_byte_expected(length, version, level, mode):
    """The one situation in which segno is known to differ."""
    payload = {"numeric": 10 * (length // 3) + (0, 4, 7)[length % 3],
               "alphanumeric": 11 * (length // 2) + 6 * (length % 2),
               "byte": 8 * length}[mode]
    bits = 4 + util.length_in_bits(QRCODE_MODE[mode], version) + payload
    spare = util.BIT_LIMIT_TABLE[QRCODE_LEVEL[level]][version] - bits
    terminator = min(4, spare)
    return (bits + terminator) % 8 == 0 and spare - terminator >= 8


def build(data, version, level, mode, mask, eci=False):
    options = {"version": version, "error": level, "mode": mode, "mask": mask, "micro": False, "boost_error": False}
    if eci:
        options.update(eci=True, encoding="utf-8")
    elif mode == "byte":
        data = data.encode("ascii")
    return segno.make(data, **options)


def library_capacities():
    code = (
        "require 'vendor/autoload.php';"
        "$out = [];"
        "foreach (range(1, 40) as $v) { foreach (GouveaTech\\QrCode\\ErrorCorrectionLevel::cases() as $l) {"
        "foreach (GouveaTech\\QrCode\\EncodingMode::cases() as $m) {"
        "$out[$v . $l->value . $m->value] = GouveaTech\\QrCode\\QrCode::capacity($v, $l, $m); } } }"
        "echo json_encode($out);"
    )
    return json.loads(subprocess.run(["php", "-r", code], cwd=ROOT, check=True, capture_output=True).stdout)


def main():
    capacities = library_capacities()
    cases = []
    counts = {"both": 0, "qrcode": 0, "segno": 0}

    def add(pattern, length, version, level, mode, mask, eci=False):
        data = repeated(pattern, length)
        sha256 = digest(build(data, version, level, mode, mask, eci).matrix)
        if eci:
            counts["segno"] += 1
        else:
            other = digest(second_opinion(data, version, level, mode, mask))
            if other == sha256:
                counts["both"] += 1
            elif extra_byte_expected(length, version, level, mode):
                sha256 = other
                counts["qrcode"] += 1
            else:
                raise SystemExit(f"the reference encoders disagree: {version}-{level} {mode} mask {mask} length {length}")
        cases.append({"pattern": pattern, "length": length, "version": version, "level": level,
                      "mode": mode, "mask": mask, "eci": eci, "sha256": sha256})

    for version in range(1, 41):
        for li, level in enumerate(LEVELS):
            for mi, (mode, pattern) in enumerate(PATTERNS.items()):
                capacity = capacities[f"{version}{level}{mode}"]
                add(pattern, capacity, version, level, mode, (version + li + mi) % 8)
                try:
                    build(repeated(pattern, capacity + 1), version, level, mode, 0)
                except segno.DataOverflowError:
                    pass
                else:
                    raise SystemExit(f"segno fits more than {capacity} in {version}-{level} {mode}")
            # A short content exercises the terminator and the pad bytes.
            mode = list(PATTERNS)[(version + li) % 3]
            add(PATTERNS[mode], max(1, capacities[f"{version}{level}{mode}"] // 3), version, level, mode, li)
        print(version, end=" ", flush=True)

    for version in (1, 2, 7, 14, 27, 40):
        for level in LEVELS:
            for mask in range(8):
                add(PATTERNS["byte"], 7, version, level, "byte", mask)

    for version, level, repeats in ((3, "L", 1), (5, "M", 2), (10, "Q", 3), (22, "H", 6), (40, "L", 40)):
        add(UTF8_PATTERN, len(UTF8_PATTERN) * repeats, version, level, "byte", (version + repeats) % 8, eci=True)

    TARGET.parent.mkdir(parents=True, exist_ok=True)
    with TARGET.open("w", encoding="utf-8", newline="\n") as out:
        from importlib.metadata import version as installed
        out.write('{"encoders": "segno %s, qrcode %s", "cases": [\n' % (segno.__version__, installed("qrcode")))
        out.write(",\n".join(json.dumps(case, ensure_ascii=True, separators=(",", ":")) for case in cases))
        out.write("\n]}\n")
    print(f"\n{len(cases)} cases written to {TARGET}")
    print(f"agreed by both: {counts['both']}, python-qrcode only (extra byte): {counts['qrcode']}, segno only (ECI): {counts['segno']}")


if __name__ == "__main__":
    main()
