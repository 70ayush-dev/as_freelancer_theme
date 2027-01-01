#!/usr/bin/env python3
"""Static validation for the AS Freelancer Theme (no TYPO3 instance needed).

Checks:
  1. php -l on every PHP file (uses $PHP_BIN, else `php` from PATH)
  2. XML well-formedness (FlexForms, XLF, Initialisation/data.xml)
  3. YAML parse (site set config/settings, Services, RTE) if PyYAML exists
  4. JSON parse (composer.json, demo-content.json)
  5. Initialisation/data.xml structure vs the impexp export format
     (header/pagetree/records/pid_lookup/site_configurations, page tree,
     container parent/column consistency, flexform XML inside records)
  6. Hardcoded UI strings in Fluid templates/partials/layouts: literal text
     nodes and aria-label/title/alt attributes that are not f:translate,
     variables or editor content
  7. Every f:translate key exists in locallang.xlf (+ de), every TCA/FlexForm/
     TSconfig label key exists in backend.xlf (+ de), settings labels exist
  8. CSS bundle exists, is smaller than sources and contains frame/space
     classes; TypoScript loads theme.min.css

Usage: python3 Tools/validate.py   (exit code 1 on any failure)
"""
import json
import os
import pathlib
import re
import subprocess
import sys
import xml.etree.ElementTree as ET

ROOT = pathlib.Path(__file__).resolve().parent.parent
FAILURES = []
WARNINGS = []


def fail(msg):
    FAILURES.append(msg)
    print("FAIL", msg)


def ok(msg):
    print("ok  ", msg)


# 1) php -l
php = os.environ.get("PHP_BIN", "php")
php_files = sorted(ROOT.rglob("*.php"))
for path in php_files:
    result = subprocess.run([php, "-l", str(path)], capture_output=True, text=True)
    if result.returncode != 0:
        fail(f"php -l {path.relative_to(ROOT)}: {result.stdout}{result.stderr}")
ok(f"php -l: {len(php_files)} files")

# 2) XML
xml_files = [p for p in ROOT.rglob("*.xml")] + [p for p in ROOT.rglob("*.xlf")]
for path in sorted(xml_files):
    try:
        ET.parse(path)
    except ET.ParseError as e:
        fail(f"XML {path.relative_to(ROOT)}: {e}")
ok(f"XML well-formed: {len(xml_files)} files")

# 3) YAML
try:
    import yaml
    yaml_files = sorted(ROOT.rglob("*.yaml")) + sorted(ROOT.rglob("*.yml"))
    for path in yaml_files:
        try:
            yaml.safe_load(path.read_text(encoding="utf-8"))
        except Exception as e:  # noqa: BLE001
            fail(f"YAML {path.relative_to(ROOT)}: {e}")
    ok(f"YAML parsed: {len(yaml_files)} files")
except ImportError:
    WARNINGS.append("PyYAML not available - YAML parse skipped")
    print("warn PyYAML not available - YAML parse skipped")

# 4) JSON
for rel in ["composer.json", "Initialisation/demo-content.json"]:
    try:
        json.loads((ROOT / rel).read_text(encoding="utf-8"))
    except Exception as e:  # noqa: BLE001
        fail(f"JSON {rel}: {e}")
ok("JSON parsed: composer.json, demo-content.json")

# 5) data.xml structure
data_xml = ROOT / "Initialisation/data.xml"
doc = ET.parse(data_xml).getroot()
if doc.tag != "T3RecordDocument":
    fail("data.xml root is not T3RecordDocument")
tops = [c.tag for c in doc]
if tops != ["header", "records", "files_fal"]:
    fail(f"data.xml top-level structure {tops} != [header, records, files_fal]")
header = doc.find("header")
for tag in ["XMLversion", "charset", "meta", "extensionDependencies", "pagetree",
            "records", "pid_lookup", "files_fal", "site_configurations"]:
    if header.find(tag) is None:
        fail(f"data.xml header missing <{tag}>")
tablerows = doc.find("records").findall("tablerow")
pages = [t for t in tablerows if t.attrib["index"].startswith("pages:")]
contents = [t for t in tablerows if t.attrib["index"].startswith("tt_content:")]
demo = json.loads((ROOT / "Initialisation/demo-content.json").read_text(encoding="utf-8"))
expected_contents = sum(
    1 + len(el.get("children", []))
    for page in demo["pages"] for el in page.get("elements", [])
)
if len(pages) != len(demo["pages"]):
    fail(f"data.xml pages {len(pages)} != demo-content {len(demo['pages'])}")
if len(contents) != expected_contents:
    fail(f"data.xml tt_content {len(contents)} != demo-content {expected_contents}")

def fields(tablerow):
    return {f.attrib["index"]: (f.text or "") for f in tablerow.find("fieldlist")}

content_by_uid = {fields(t)["uid"]: fields(t) for t in contents}
for uid, row in content_by_uid.items():
    if row.get("tx_asft_container_parent", "0") not in ("", "0"):
        parent = content_by_uid.get(row["tx_asft_container_parent"])
        if parent is None:
            fail(f"tt_content {uid} container parent {row['tx_asft_container_parent']} missing")
        elif parent["CType"] not in ("asft_section", "asft_grid2", "asft_grid3"):
            fail(f"tt_content {uid} parent is not a container CType")
    if row.get("pi_flexform"):
        try:
            ET.fromstring(row["pi_flexform"])
        except ET.ParseError as e:
            fail(f"tt_content {uid} pi_flexform XML invalid: {e}")
titles = [fields(t)["title"] for t in pages]
ok(f"data.xml: {len(pages)} pages {titles}, {len(contents)} content elements, "
   "container links + flexforms consistent")

# 6) Hardcoded strings in Fluid
fluid_files = sorted((ROOT / "Resources/Private").rglob("*.html")) + [
    ROOT / "Resources/Private/Templates/Llms.txt"
]
literal_re = re.compile(r">\s*([A-Za-z][A-Za-z ,.!?'\-]{2,})\s*<")
attr_re = re.compile(r'(aria-label|title|alt)="([^"{]+)"')
hardcoded = []
for path in fluid_files:
    text = path.read_text(encoding="utf-8")
    text = re.sub(r"<f:comment>.*?</f:comment>", "", text, flags=re.S)
    text = re.sub(r"<script.*?</script>", "", text, flags=re.S)
    for match in literal_re.finditer(text):
        if match.group(1).strip() in ("hidden", "website", "dark", "off"):
            continue  # HTML attribute / meta values, not UI text
        hardcoded.append(f"{path.relative_to(ROOT)}: text '{match.group(1).strip()}'")
    for match in attr_re.finditer(text):
        hardcoded.append(f"{path.relative_to(ROOT)}: {match.group(1)}='{match.group(2)}'")
if hardcoded:
    for item in hardcoded:
        fail("hardcoded UI string: " + item)
else:
    ok(f"no hardcoded UI strings in {len(fluid_files)} Fluid files")

# 7) Translation keys exist (EN + DE)
def xlf_ids(path):
    ns = "{urn:oasis:names:tc:xliff:document:1.2}"
    return {tu.attrib["id"] for tu in ET.parse(path).getroot().iter(ns + "trans-unit")}

lang = ROOT / "Resources/Private/Language"
locallang = xlf_ids(lang / "locallang.xlf")
locallang_de = xlf_ids(lang / "de.locallang.xlf")
backend = xlf_ids(lang / "backend.xlf")
backend_de = xlf_ids(lang / "de.backend.xlf")
used = set()
for path in fluid_files:
    used |= set(re.findall(r"f:translate\(key: '([^']+)'", path.read_text(encoding="utf-8")))
missing = used - locallang
if missing:
    fail(f"locallang keys missing: {sorted(missing)}")
if locallang != locallang_de:
    fail(f"locallang EN/DE key mismatch: {sorted(locallang ^ locallang_de)}")
if backend != backend_de:
    fail(f"backend EN/DE key mismatch: {sorted(backend ^ backend_de)}")

label_keys = set()
for path in [ROOT / "Configuration/TCA/Overrides/tt_content.php",
             ROOT / "Configuration/Sets/Freelancer/page.tsconfig"]:
    label_keys |= set(re.findall(r"as_freelancer_theme\.backend:([A-Za-z0-9_.\-]+)",
                                 path.read_text(encoding="utf-8")))
for path in (ROOT / "Configuration/BackendLayouts").glob("*.tsconfig"):
    label_keys |= set(re.findall(r"as_freelancer_theme\.backend:([A-Za-z0-9_.\-]+)",
                                 path.read_text(encoding="utf-8")))
for path in (ROOT / "Configuration/FlexForms").glob("*.xml"):
    label_keys |= set(re.findall(r"backend\.xlf:([A-Za-z0-9_.\-]+)",
                                 path.read_text(encoding="utf-8")))
# TCA builds CType keys dynamically: tt_content.CType.<cType>.label/description
dynamic = {k for k in label_keys if k.endswith((".", "_"))}
label_keys -= dynamic
for ctype in ["asft_hero", "asft_services", "asft_projects", "asft_stats",
              "asft_testimonials", "asft_pricing", "asft_faq", "asft_cta",
              "asft_section", "asft_grid2", "asft_grid3"]:
    label_keys.add(f"tt_content.CType.{ctype}.label")
    label_keys.add(f"tt_content.CType.{ctype}.description")
missing_backend = label_keys - backend
if missing_backend:
    fail(f"backend.xlf keys missing: {sorted(missing_backend)}")
ok(f"translation keys: {len(used)} frontend, {len(label_keys)} backend, EN=DE")

set_labels = xlf_ids(ROOT / "Configuration/Sets/Freelancer/labels.xlf")
set_labels_de = xlf_ids(ROOT / "Configuration/Sets/Freelancer/de.labels.xlf")
settings_yaml = (ROOT / "Configuration/Sets/Freelancer/settings.definitions.yaml").read_text(encoding="utf-8")
setting_keys = {k for k in re.findall(r"^  (freelancer[.\w]*):", settings_yaml, flags=re.M) if "." in k}
missing_settings = {f"settings.{k}" for k in setting_keys} - set_labels
if missing_settings:
    fail(f"site-set labels missing: {sorted(missing_settings)}")
if set_labels != set_labels_de:
    fail("site-set labels EN/DE mismatch")
ok(f"site-set setting labels: {len(setting_keys)} settings labelled EN+DE")

# 8) CSS bundle
css_dir = ROOT / "Resources/Public/Css"
sources = [css_dir / n for n in ["variables.css", "base.css", "layout.css", "components.css",
                                 "content-elements.css", "forms.css", "dark.css", "responsive.css"]]
bundle = css_dir / "theme.min.css"
if not bundle.exists():
    fail("theme.min.css missing - run Tools/build-css.py")
else:
    source_size = sum(p.stat().st_size for p in sources)
    bundle_text = bundle.read_text(encoding="utf-8")
    if bundle.stat().st_size >= source_size:
        fail("theme.min.css is not smaller than sources")
    for needle in ["frame-space-before-extra-small", "frame-space-after-extra-large",
                   "frame-asft-dark", "asft-grid-3", "data-theme", "--violet"]:
        if needle not in bundle_text:
            fail(f"theme.min.css missing '{needle}'")
    ok(f"CSS: sources {source_size} B -> theme.min.css {bundle.stat().st_size} B")
setup = (ROOT / "Configuration/Sets/Freelancer/setup.typoscript").read_text(encoding="utf-8")
if "theme.min.css" not in setup:
    fail("TypoScript does not load theme.min.css")
if "http://" in setup or "https://" in setup:
    fail("TypoScript references an external URL (CDN?)")

print()
if WARNINGS:
    print("Warnings:", "; ".join(WARNINGS))
if FAILURES:
    print(f"{len(FAILURES)} failure(s)")
    sys.exit(1)
print("All checks passed.")
