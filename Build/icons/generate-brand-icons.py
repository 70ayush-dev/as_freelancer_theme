#!/usr/bin/env python3
"""Generate AS Freelancer Theme backend SVG icons (brand frame + glyph + accent dot)."""
from __future__ import annotations

import os

OUT = os.path.join(os.path.dirname(__file__), "..", "..", "Resources", "Public", "Icons")

FRAME = """<defs>
    <linearGradient id="{gid}" x1="32" y1="2" x2="32" y2="62" gradientUnits="userSpaceOnUse">
      <stop stop-color="#14191d"/>
      <stop offset="0.5" stop-color="#131112"/>
      <stop offset="1" stop-color="#140808"/>
    </linearGradient>
  </defs>
  <rect x="2" y="2" width="60" height="60" rx="13" fill="url(#{gid})" stroke="#39464e" stroke-width="1.5"/>"""

ACCENT = '<circle cx="{ax}" cy="{ay}" r="3.25" fill="#4972f2"/>'

GLYPH_STYLE = 'fill="none" stroke="#f6f5f0" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"'


def svg(gid: str, body: str, ax: str = "46", ay: str = "44") -> str:
    return f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" role="img" aria-hidden="true">
  {FRAME.format(gid=gid)}
  <g {GLYPH_STYLE}>
{body}
  </g>
  {ACCENT.format(ax=ax, ay=ay)}
</svg>
'''


ICONS: dict[str, str] = {
    "Extension.svg": """  <path fill="#f6f5f0" stroke="none" d="M17 42V22l9 20h5l9-20v20h-4V26l-7 16h-5l-7-16v16z"/>
  <path fill="#f6f5f0" stroke="none" d="M37 22c6.5 0 10 3.2 10 8.8 0 5.4-3.2 8.7-9 9.2v-4c3.4-.3 5.4-2 5.4-5.1 0-3.1-2-5-5.4-5.2V22zm0 19.6v4.4h-4.2V42h4.2z"/>
  <circle cx="46.5" cy="41.5" r="3.25" fill="#4972f2"/>""",
}

# Extension uses custom (filled letters) — wrap differently
EXTENSION = '''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" role="img" aria-hidden="true">
  <defs>
    <linearGradient id="g-ext" x1="32" y1="2" x2="32" y2="62" gradientUnits="userSpaceOnUse">
      <stop stop-color="#14191d"/>
      <stop offset="0.5" stop-color="#131112"/>
      <stop offset="1" stop-color="#140808"/>
    </linearGradient>
  </defs>
  <rect x="2" y="2" width="60" height="60" rx="13" fill="url(#g-ext)" stroke="#39464e" stroke-width="1.5"/>
  <text x="32" y="41" text-anchor="middle" font-family="ui-sans-serif,system-ui,-apple-system,sans-serif" font-size="22" font-weight="700" fill="#f6f5f0" letter-spacing="-1.5">AS</text>
  <circle cx="46.5" cy="41.5" r="3.25" fill="#4972f2"/>
</svg>
'''

CE: dict[str, tuple[str, str]] = {
    "ce-hero.svg": ("g-hero", """    <path d="M20 40V24l12 16 12-16v16"/>
    <path d="M18 22h28"/>"""),
    "ce-services.svg": ("g-services", """    <rect x="20" y="22" width="10" height="10" rx="1.5"/>
    <rect x="34" y="22" width="10" height="10" rx="1.5"/>
    <rect x="20" y="36" width="10" height="10" rx="1.5"/>
    <rect x="34" y="36" width="10" height="10" rx="1.5"/>"""),
    "ce-projects.svg": ("g-projects", """    <rect x="20" y="24" width="24" height="18" rx="2"/>
    <path d="M20 32l7-6 6 5 5-4 6 5"/>"""),
    "ce-project-list.svg": ("g-plist", """    <path d="M22 24h20M22 32h20M22 40h14"/>
    <circle cx="40" cy="40" r="2" fill="#f6f5f0" stroke="none"/>"""),
    "ce-stats.svg": ("g-stats", """    <path d="M22 40V30M30 40V26M38 40V34M46 40V22"/>"""),
    "ce-testimonials.svg": ("g-test", """    <path d="M22 28c0-4 3-6 6-6s6 2 6 6v2H22zm8 10v4"/>
    <path d="M36 28h12v12H36z"/>"""),
    "ce-pricing.svg": ("g-price", """    <rect x="18" y="24" width="12" height="22" rx="2"/>
    <rect x="34" y="24" width="12" height="22" rx="2"/>
    <path d="M24 32h4M40 30h4"/>"""),
    "ce-faq.svg": ("g-faq", """    <circle cx="32" cy="27" r="5"/>
    <path d="M26 38c2-3 4-4 6-4s4 1 6 4"/>"""),
    "ce-blog.svg": ("g-blog", """    <rect x="22" y="22" width="20" height="22" rx="2"/>
    <path d="M26 28h12M26 34h12M26 40h8"/>"""),
    "ce-cta.svg": ("g-cta", """    <path d="M26 32h16M38 28l4 4-4 4"/>
    <rect x="18" y="26" width="28" height="12" rx="6"/>"""),
    "ce-section.svg": ("g-section", """    <rect x="18" y="26" width="28" height="16" rx="2"/>
    <path d="M22 30h20"/>"""),
    "ce-grid2.svg": ("g-g2", """    <rect x="20" y="24" width="11" height="20" rx="1.5"/>
    <rect x="33" y="24" width="11" height="20" rx="1.5"/>"""),
    "ce-grid3.svg": ("g-g3", """    <rect x="18" y="24" width="9" height="20" rx="1.5"/>
    <rect x="27.5" y="24" width="9" height="20" rx="1.5"/>
    <rect x="37" y="24" width="9" height="20" rx="1.5"/>"""),
    "ce-grid4.svg": ("g-g4", """    <rect x="19" y="25" width="11" height="8" rx="1"/>
    <rect x="34" y="25" width="11" height="8" rx="1"/>
    <rect x="19" y="36" width="11" height="8" rx="1"/>
    <rect x="34" y="36" width="11" height="8" rx="1"/>"""),
    "ce-grid5.svg": ("g-g5", """    <rect x="18" y="25" width="8" height="8" rx="1"/>
    <rect x="28" y="25" width="8" height="8" rx="1"/>
    <rect x="38" y="25" width="8" height="8" rx="1"/>
    <rect x="23" y="36" width="8" height="8" rx="1"/>
    <rect x="33" y="36" width="8" height="8" rx="1"/>"""),
    "ce-grid6.svg": ("g-g6", """    <rect x="19" y="25" width="8" height="7" rx="1"/>
    <rect x="28" y="25" width="8" height="7" rx="1"/>
    <rect x="37" y="25" width="8" height="7" rx="1"/>
    <rect x="19" y="35" width="8" height="7" rx="1"/>
    <rect x="28" y="35" width="8" height="7" rx="1"/>
    <rect x="37" y="35" width="8" height="7" rx="1"/>"""),
    "ce-accordion.svg": ("g-acc", """    <path d="M20 26h24"/>
    <path d="M20 34h24M38 34l4-4M38 34l4 4"/>
    <path d="M20 42h24"/>"""),
    "ce-tabs.svg": ("g-tabs", """    <path d="M20 26h8M32 26h12"/>
    <rect x="20" y="30" width="24" height="14" rx="2"/>"""),
    "tx-asft-project.svg": ("g-proj", """    <path d="M20 38l12-14 12 14z"/>
    <path d="M26 38h12"/>"""),
}

os.makedirs(OUT, exist_ok=True)
with open(os.path.join(OUT, "Extension.svg"), "w", encoding="utf-8") as f:
    f.write(EXTENSION)
for name, (gid, body) in CE.items():
    with open(os.path.join(OUT, name), "w", encoding="utf-8") as f:
        f.write(svg(gid, body))
print("Wrote", len(CE) + 1, "icons to", OUT)