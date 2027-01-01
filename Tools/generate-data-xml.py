#!/usr/bin/env python3
"""Generate Initialisation/data.xml (TYPO3 impexp export format) from
Initialisation/demo-content.json.

The structure mirrors what TYPO3's impexp writes on export (and what
typo3/theme-camino ships): <T3RecordDocument> with <header> (meta,
extensionDependencies, pagetree, records summary, pid_lookup, files_fal,
site_configurations), <records> (tablerow/fieldlist) and <files_fal>.
On first activation TYPO3 (EXT:impexp, ImportContentOnPackageInitialization)
imports Initialisation/data.xml automatically, once.

No files are seeded, so files_fal is empty and no sys_file records exist.
Button links use t3://page?uid=… (demo page uids) with impexp softref
tokenisation, so TYPO3 remaps them to the imported page uids on import and
they also work when the site base is a subpath (plain /contact/ paths broke
there). Verified against TYPO3 14.3 EXT:impexp Import.php: container
children need rels/<tx_asft_children_N>/type=db/itemArray entries or the
inline parent pointer is zeroed on import and children never render.

Usage: python3 Tools/generate-data-xml.py
"""
import hashlib
import json
import pathlib
import re
import xml.etree.ElementTree as ET

ROOT = pathlib.Path(__file__).resolve().parent.parent
DATA = json.loads((ROOT / "Initialisation/demo-content.json").read_text(encoding="utf-8"))
OUT = ROOT / "Initialisation/data.xml"


def flexform_xml(flex: dict) -> str:
    if not flex:
        return ""
    fields = "".join(
        f'<field index="settings.{k}"><value index="vDEF">{escape(v)}</value></field>'
        for k, v in flex.items()
    )
    return (
        '<?xml version="1.0" encoding="utf-8" standalone="yes" ?>\n'
        f'<T3FlexForms><data><sheet index="sDEF"><language index="lDEF">{fields}'
        "</language></sheet></data></T3FlexForms>"
    )


def escape(text: str) -> str:
    return (
        str(text)
        .replace("&", "&amp;")
        .replace("<", "&lt;")
        .replace(">", "&gt;")
    )


# Flatten pages + elements (container children become tt_content rows too).
pages = DATA["pages"]
elements = []  # (page_uid, element dict, parent_uid, column)
for page in pages:
    for el in page.get("elements", []):
        elements.append((page["uid"], el, 0, 0))
        for child in el.get("children", []):
            elements.append((page["uid"], child, el["uid"], child.get("column", 1)))

# Field lists mirror a real impexp export of pages/tt_content in TYPO3 v14.
PAGE_FIELDS = [
    "uid", "pid", "hidden", "starttime", "endtime", "fe_group", "rowDescription",
    "editlock", "sys_language_uid", "l10n_parent", "l10n_source", "content_from_pid",
    "sitemap_priority", "doktype", "title", "slug", "TSconfig", "php_tree_stop",
    "categories", "layout", "extendToSubpages", "nav_title", "nav_hide", "subtitle",
    "target", "lastUpdated", "newUntil", "cache_timeout", "cache_tags", "no_search",
    "keywords", "description", "abstract", "author", "author_email", "media",
    "is_siteroot", "module", "l18n_cfg", "backend_layout",
    "backend_layout_next_level", "tsconfig_includes", "seo_title", "no_index",
    "no_follow", "sitemap_changefreq", "canonical_link", "og_title", "og_description",
    "og_image", "twitter_title", "twitter_description", "twitter_image", "twitter_card",
]
CONTENT_FIELDS = [
    "uid", "pid", "hidden", "starttime", "endtime", "fe_group", "rowDescription",
    "editlock", "sys_language_uid", "l18n_parent", "l10n_source", "colPos", "CType",
    "header", "frame_class", "categories", "layout", "space_before_class",
    "space_after_class", "date", "header_layout", "header_position", "header_link",
    "subheader", "bodytext", "sectionIndex", "linkToTop", "pi_flexform", "sorting",
    "tx_asft_container_parent", "tx_asft_container_column",
    "tx_asft_children_1", "tx_asft_children_2", "tx_asft_children_3",
]


def page_row(page: dict) -> dict:
    row = {f: "" for f in PAGE_FIELDS}
    row.update(
        uid=page["uid"], pid=page["pid"], hidden=0, starttime=0, endtime=0,
        editlock=0, sys_language_uid=0, l10n_parent=0, l10n_source=0,
        content_from_pid=0, doktype=1, title=page["title"], slug=page["slug"],
        php_tree_stop=0, categories=0, layout=0, extendToSubpages=0, nav_hide=0,
        subtitle=page.get("subtitle", ""), lastUpdated=0, newUntil=0,
        cache_timeout=0, no_search=0, description=page.get("description", ""),
        media=0, is_siteroot=page.get("is_siteroot", 0), l18n_cfg=0,
        backend_layout=page.get("backend_layout", ""),
        backend_layout_next_level=page.get("backend_layout_next_level", ""),
        no_index=0, no_follow=0,
    )
    return row


def content_row(page_uid: int, el: dict, parent: int, column: int, sorting: int) -> dict:
    row = {f: "" for f in CONTENT_FIELDS}
    children = el.get("children", [])
    row.update(
        uid=el["uid"], pid=page_uid, hidden=0, starttime=0, endtime=0, editlock=0,
        sys_language_uid=0, l18n_parent=0, l10n_source=0,
        colPos=el.get("colPos", 200 + column if parent else 0),
        CType=el["CType"], header=el.get("header", ""),
        frame_class=el.get("frame_class", "default"), categories=0, layout=0,
        space_before_class=el.get("space_before_class", ""),
        space_after_class=el.get("space_after_class", ""), date=0, header_layout=0,
        subheader=el.get("subheader", ""), bodytext=el.get("bodytext", ""),
        sectionIndex=1, linkToTop=0, pi_flexform=flexform_xml(el.get("flex", {})),
        sorting=sorting, tx_asft_container_parent=parent,
        tx_asft_container_column=column,
        tx_asft_children_1=sum(1 for c in children if c.get("column", 1) == 1),
        tx_asft_children_2=sum(1 for c in children if c.get("column", 1) == 2),
        tx_asft_children_3=sum(1 for c in children if c.get("column", 1) == 3),
    )
    return row


def el(parent, tag, text=None, **attrib):
    node = ET.SubElement(parent, tag, attrib)
    if text is not None:
        node.text = str(text)
    return node


def relations(parent, child_uids):
    """Header records summary relations (flat element list, export format)."""
    if not child_uids:
        return
    rels = el(parent, "relations", index="rels", type="array")
    for uid in child_uids:
        item = el(rels, "element", index=f"tt_content:{uid}", type="array")
        el(item, "id", uid)
        el(item, "table", "tt_content")


def flex_links(element):
    """[(flex key, demo page uid, token)] for t3://page?uid=N flex values."""
    links = []
    for key, value in element.get("flex", {}).items():
        match = re.fullmatch(r"t3://page\?uid=(\d+)", str(value))
        if match:
            token = hashlib.md5(
                f"{element['uid']}:{key}:{value}".encode()
            ).hexdigest()
            links.append((key, int(match.group(1)), token))
    return links


def header_softrefs(parent, element):
    links = flex_links(element)
    if not links:
        return
    softrefs = el(parent, "softrefs", type="array")
    for key, page_uid, token in links:
        value = f"t3://page?uid={page_uid}"
        item = el(
            softrefs, "softref_element",
            index=f"pi_flexform:typolink:{token}:0", type="array",
        )
        el(item, "field", "pi_flexform")
        el(item, "spKey", "typolink")
        el(item, "structurePath", f"sDEF/lDEF/settings.{key}/vDEF/")
        el(item, "matchString", value)
        subst = el(item, "subst", type="array")
        el(subst, "type", "db")
        el(subst, "recordRef", f"pages:{page_uid}")
        el(subst, "tokenID", token)
        el(subst, "tokenValue", value)


def record_relations(parent, element):
    """Tablerow rels in real impexp format: one <field> per relation field.

    Container children: rels/tx_asft_children_<column> db relations, which
    make the importer restore tx_asft_container_parent/column on the
    children (it zeroes the inline parent pointer first). FlexForm button
    links: rels/pi_flexform type=flex with softref tokenised content.
    """
    children = element.get("children", [])
    links = flex_links(element)
    if not children and not links:
        return
    related = el(parent, "related", index="rels", type="array")
    for column in (1, 2, 3):
        column_children = [c for c in children if c.get("column", 1) == column]
        if not column_children:
            continue
        field = el(related, "field", index=f"tx_asft_children_{column}")
        el(field, "type", "db")
        item_array = el(field, "relations", index="itemArray", type="array")
        for i, child in enumerate(column_children):
            item = el(item_array, "element", index=str(i), type="array")
            el(item, "id", child["uid"])
            el(item, "table", "tt_content")
    if links:
        field = el(related, "field", index="pi_flexform")
        el(field, "type", "flex")
        flex_rels = el(field, "flexFormRels", index="flexFormRels", type="array")
        softrefs = el(flex_rels, "softrefs", index="softrefs", type="array")
        for key, _page_uid, token in links:
            item = el(
                softrefs, "element",
                index=f"sDEF/lDEF/settings.{key}/vDEF/", type="array",
            )
            el(item, "tokenizedContent", "{softref:" + token + "}")


doc = ET.Element("T3RecordDocument")
header = el(doc, "header", type="array")
el(header, "XMLversion", "1.0")
el(header, "charset", "utf-8")
meta = el(header, "meta", type="array")
el(meta, "title", "AS Freelancer Theme — demo content")
el(meta, "packager_username", "as_freelancer_theme")
el(meta, "packager_email", "hello@ayush404.in")
el(meta, "TYPO3_version", "14.0.0")
el(meta, "created", "Generated by Tools/generate-data-xml.py from Initialisation/demo-content.json")
static = el(header, "static_tables", index="relStaticTables", type="array")
for i, table in enumerate(["be_groups", "be_users"]):
    el(static, "tablename", table, index=str(i))
deps = el(header, "extensionDependencies", type="array")
for i, ext in enumerate(["as_freelancer_theme", "fluid_styled_content"]):
    el(deps, "extkey", ext, index=str(i))

# Pagetree (nested nodes, like an impexp export).
tree = el(header, "pagetree", type="array")
by_pid = {}
for page in pages:
    by_pid.setdefault(page["pid"], []).append(page)


def add_node(parent, page):
    node = el(parent, "node", index=str(page["uid"]), type="array")
    el(node, "uid", page["uid"])
    children = by_pid.get(page["uid"], [])
    if children:
        sub = el(node, "node", index="subrow", type="array")
        for child in children:
            add_node(sub, child)


for root_page in by_pid.get(0, []):
    add_node(tree, root_page)

sorting = {}
content_rows = []
for page_uid, element, parent, column in elements:
    key = (page_uid, element.get("colPos", 0), parent)
    sorting[key] = sorting.get(key, 0) + 256
    content_rows.append((element, content_row(page_uid, element, parent, column, sorting[key])))

# Header records summary.
summary = el(header, "records", type="array")
pages_table = el(summary, "table", index="pages", type="array")
for page in pages:
    rec = el(pages_table, "rec", index=str(page["uid"]), type="array")
    el(rec, "uid", page["uid"])
    el(rec, "pid", page["pid"])
    el(rec, "title", page["title"])
content_table = el(summary, "table", index="tt_content", type="array")
for element, row in content_rows:
    rec = el(content_table, "rec", index=str(row["uid"]), type="array")
    el(rec, "uid", row["uid"])
    el(rec, "pid", row["pid"])
    el(rec, "title", row["header"] or "[No title]")
    relations(rec, [c["uid"] for c in element.get("children", [])])
    header_softrefs(rec, element)

# pid_lookup: pid -> table -> one "1" marker per record (export format).
pid_lookup = el(header, "pid_lookup", type="array")
lookup = {}
for page in pages:
    lookup.setdefault(page["pid"], {}).setdefault("pages", []).append(1)
for _element, row in content_rows:
    lookup.setdefault(row["pid"], {}).setdefault("tt_content", []).append(1)
for pid in sorted(lookup):
    pc = el(pid_lookup, "page_contents", index=str(pid), type="array")
    for table, markers in lookup[pid].items():
        table_node = el(pc, "table", index=table, type="array")
        for marker in markers:
            el(table_node, "uid", marker)

el(header, "files_fal", type="array")

# Site configuration, so a fresh install gets a working site (set dependency
# included). Identifier/base can be changed afterwards in the Sites module.
site = DATA["site"]
sites = el(header, "site_configurations", type="array")
site_node = el(sites, site["identifier"], type="array")
el(site_node, "base", site["base"])
site_deps = el(site_node, "dependencies", type="array")
for i, dep in enumerate(site["dependencies"]):
    el(site_deps, "numIndex", dep, index=str(i))
languages = el(site_node, "languages", type="array")
lang = el(languages, "numIndex", index="0", type="array")
el(lang, "title", "English")
el(lang, "enabled", 1)
el(lang, "locale", "en_US.UTF-8")
el(lang, "hreflang", "en-US")
el(lang, "base", "/")
el(lang, "websiteTitle", site["websiteTitle"])
el(lang, "navigationTitle", "English")
el(lang, "flag", "global")
el(lang, "languageId", 0)
el(site_node, "rootPageId", pages[0]["uid"])
el(site_node, "websiteTitle", site["websiteTitle"])

# Full records.
records = el(doc, "records", type="array")
for page in pages:
    row = page_row(page)
    tablerow = el(records, "tablerow", index=f"pages:{row['uid']}", type="array")
    fieldlist = el(tablerow, "fieldlist", index="data", type="array")
    for field in PAGE_FIELDS:
        el(fieldlist, "field", row[field], index=field)
for element, row in content_rows:
    tablerow = el(records, "tablerow", index=f"tt_content:{row['uid']}", type="array")
    fieldlist = el(tablerow, "fieldlist", index="data", type="array")
    for field in CONTENT_FIELDS:
        el(fieldlist, "field", row[field], index=field)
    record_relations(tablerow, element)

el(doc, "files_fal", type="array")

ET.indent(doc, space="\t")
xml = ET.tostring(doc, encoding="unicode")
OUT.write_text(
    '<?xml version="1.0" encoding="utf-8" standalone="yes" ?>\n' + xml + "\n",
    encoding="utf-8",
)
print(f"Wrote {OUT} ({OUT.stat().st_size} bytes, {len(pages)} pages, {len(content_rows)} content elements)")
