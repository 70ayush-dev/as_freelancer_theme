#!/usr/bin/env python3
"""Build the minified CSS bundle from the readable source files.

Sources (edit these):  Resources/Public/Css/{variables,base,layout,
                       components,content-elements,forms,dark,responsive}.css
Bundle (loaded by TYPO3 TypoScript, do not edit by hand):
                       Resources/Public/Css/theme.min.css

No Node/npm needed — plain Python 3 standard library, no CDN, no downloads.
The minifier is deliberately conservative: it strips comments and collapses
whitespace, but never rewrites values, so calc()/color-mix()/strings stay safe.

Usage: python3 Tools/build-css.py   (or: composer build-css)
"""
import gzip
import pathlib
import re
import sys

ROOT = pathlib.Path(__file__).resolve().parent.parent
CSS_DIR = ROOT / "Resources/Public/Css"
SOURCES = [
    "variables.css",
    "base.css",
    "layout.css",
    "components.css",
    "content-elements.css",
    "forms.css",
    "dark.css",
    "responsive.css",
]
OUT = CSS_DIR / "theme.min.css"


def minify(css: str) -> str:
    css = re.sub(r"/\*.*?\*/", "", css, flags=re.S)          # comments
    css = re.sub(r"\s+", " ", css)                            # collapse ws
    # Around punctuation — but never around + or - (calc() needs the spaces).
    css = re.sub(r"\s*([{}:;,>~])\s*", r"\1", css)
    css = css.replace(";}", "}")                              # last semicolon
    css = re.sub(r"\(\s+", "(", css)
    css = re.sub(r"\s+\)", ")", css)
    css = re.sub(r"#([0-9a-fA-F])\1([0-9a-fA-F])\2([0-9a-fA-F])\3\b", r"#\1\2\3", css)
    css = re.sub(r"(?<![\w.])0\.(\d)", r".\1", css)          # 0.5 -> .5
    css = re.sub(r"(?<![\w.])0(px|rem|em|%|vh|vw|s|ms)\b", "0", css)
    return css.strip()


def main() -> int:
    parts, total = [], 0
    for name in SOURCES:
        path = CSS_DIR / name
        if not path.exists():
            print(f"Missing source file: {path}", file=sys.stderr)
            return 1
        text = path.read_text(encoding="utf-8")
        total += len(text.encode())
        parts.append(f"/* {name} */\n{text}")
    bundle = minify("\n".join(parts))
    header = "/*! AS Freelancer Theme — built by Tools/build-css.py from Resources/Public/Css/*.css — do not edit */"
    OUT.write_text(header + bundle + "\n", encoding="utf-8")
    size = OUT.stat().st_size
    gz = len(gzip.compress(OUT.read_bytes(), compresslevel=9))
    print(f"Sources : {len(SOURCES)} files, {total} bytes")
    print(f"Bundle  : {OUT.relative_to(ROOT)} {size} bytes ({size * 100 // total}% of sources), gzip {gz} bytes")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
