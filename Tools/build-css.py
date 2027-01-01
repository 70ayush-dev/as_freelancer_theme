#!/usr/bin/env python3
"""Bundle and minify Resources/Public/Css/{fonts,fonts-extra,theme}.css into theme.min.css."""
import pathlib
import re

ROOT = pathlib.Path(__file__).resolve().parent.parent
CSS_DIR = ROOT / "Resources" / "Public" / "Css"
SOURCES = ["fonts.css", "fonts-extra.css", "theme.css"]
OUT = CSS_DIR / "theme.min.css"

def minify(css: str) -> str:
    css = re.sub(r"/\*.*?\*/", "", css, flags=re.S)
    css = re.sub(r"\s+", " ", css)
    css = re.sub(r"\s*([{}:;,>+~])\s*", r"\1", css)
    css = css.replace(";}", "}")
    return css.strip() + "\n"

parts = []
for name in SOURCES:
    p = CSS_DIR / name
    if p.exists():
        parts.append(p.read_text(encoding="utf-8"))

raw = "\n".join(parts)
minified = minify(raw)
OUT.write_text(minified, encoding="utf-8")
print(f"Built {OUT.relative_to(ROOT)}: {len(raw)} -> {len(minified)} bytes")
