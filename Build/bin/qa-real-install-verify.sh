#!/usr/bin/env bash
# Hands-on verification: fresh / existing / classic installs (SQLite; MySQL when available).
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
THEME_PKG="$ROOT"
OUT="${1:-/tmp/asft-qa-verify}"
COMPOSER="${COMPOSER:-php $ROOT/Build/bin/composer.phar}"
mkdir -p "$OUT"
log() { echo "[$(date -Iseconds)] $*" | tee -a "$OUT/run.log"; }

find_db() {
  local dir="$1"
  ls -t "$dir"/var/sqlite/*.sqlite 2>/dev/null | head -1
}

DB_CHECKS() {
  local dbfile="$1"
  sqlite3 "$dbfile" <<'SQL'
.headers on
.mode column
SELECT 'tt_content_translated_wrong_pid' AS check_name, COUNT(*) AS cnt
FROM tt_content AS tce
INNER JOIN pages AS overlay ON overlay.uid = tce.pid AND overlay.deleted = 0 AND overlay.sys_language_uid > 0
INNER JOIN pages AS parent ON parent.uid = overlay.l10n_parent
WHERE tce.deleted=0 AND tce.sys_language_uid > 0 AND tce.pid != parent.uid;
SELECT 'tx_asft_item_orphan' AS check_name, COUNT(*) AS cnt FROM tx_asft_item WHERE deleted=0 AND uid_foreign=0;
SELECT 'tx_container_parent_zero_children' AS check_name, COUNT(*) AS cnt
FROM tt_content WHERE deleted=0 AND colPos >= 200 AND tx_container_parent=0;
SQL
}

CURL_GREP() {
  local base="$1"
  local report="$2"
  {
    echo "## curl $base"
    for path in / /de/ /fr/ /about /de/ueber-mich /contact /de/kontakt /elements /de/elemente /blog /portfolio/nordic-roast-coffee; do
      code=$(curl -sS -o "$OUT/body.html" -w '%{http_code}' "$base$path" || true)
      echo "$path HTTP $code"
      case "$path" in
        /de/) grep -q 'Startseite\|Ich entwickle' "$OUT/body.html" && echo "  OK de home marker" || echo "  FAIL de home marker";;
        /de/elemente) grep -q 'accordion\|details\|data-tabs' "$OUT/body.html" && echo "  OK elements markup" || echo "  FAIL elements";;
        /de/kontakt) grep -q 'großartiges bauen\|Lassen wir' "$OUT/body.html" && echo "  OK de contact" || echo "  FAIL de contact";;
      esac
    done
    echo "--- sitemap ---"
    curl -sS "$base/sitemap.xml" | head -40
  } >> "$report" 2>&1
}

run_fresh_sqlite() {
  local dir="$OUT/fresh-sqlite"
  rm -rf "$dir"
  mkdir -p "$dir"
  log "Fresh SQLite install in $dir"
  (cd "$dir" && $COMPOSER create-project --no-interaction typo3/cms-base-distribution:^14 .)
  (cd "$dir" && $COMPOSER config repositories.as-ft path "$THEME_PKG")
  (cd "$dir" && $COMPOSER require --no-interaction as/as-freelancer-theme:@dev b13/container georgringer/news)
  (cd "$dir" && vendor/bin/typo3 setup -n --server-type=other --driver=sqlite --dbname="$dir/var/sqlite/cms.sqlite" --admin-username=admin --admin-user-password='Password1!' --project-name=QA --create-site='https://localhost/' 2>&1 | tee "$OUT/fresh-setup.log")
  (cd "$dir" && vendor/bin/typo3 extension:setup 2>&1 | tee "$OUT/fresh-extension-setup-1.log")
  (cd "$dir" && vendor/bin/typo3 extension:setup 2>&1 | tee "$OUT/fresh-extension-setup-2.log")
  DB_CHECKS "$(find_db "$dir")" | tee "$OUT/fresh-db.txt"
  php -S 127.0.0.1:8110 -t "$dir/public" >/dev/null 2>&1 &
  echo $! > "$OUT/fresh-php.pid"
  sleep 2
  CURL_GREP "http://127.0.0.1:8110" "$OUT/fresh-curl.txt"
  kill "$(cat "$OUT/fresh-php.pid")" || true
}

run_existing_sqlite() {
  local dir="$OUT/existing-sqlite"
  rm -rf "$dir"
  mkdir -p "$dir"
  log "Existing instance SQLite in $dir"
  (cd "$dir" && $COMPOSER create-project --no-interaction typo3/cms-base-distribution:^14 .)
  (cd "$dir" && vendor/bin/typo3 setup -n --server-type=other --driver=sqlite --dbname="$dir/var/sqlite/cms.sqlite" --admin-username=admin --admin-user-password='Password1!' --project-name=Camino --create-site='https://localhost/' 2>&1 | tee "$OUT/existing-camino-setup.log")
  (cd "$dir" && $COMPOSER config repositories.as-ft path "$THEME_PKG")
  (cd "$dir" && $COMPOSER require --no-interaction as/as-freelancer-theme:@dev b13/container georgringer/news)
  set +e
  (cd "$dir" && vendor/bin/typo3 extension:setup -e container -e news -e as_freelancer_theme 2>&1 | tee "$OUT/existing-extension-setup.log")
  ec=$?
  set -e
  echo "extension:setup exit=$ec" | tee "$OUT/existing-extension-setup-exit.txt"
  DB_CHECKS "$(find_db "$dir")" | tee "$OUT/existing-db.txt"
  php -S 127.0.0.1:8111 -t "$dir/public" >/dev/null 2>&1 &
  echo $! > "$OUT/existing-php.pid"
  sleep 2
  CURL_GREP "http://127.0.0.1:8111" "$OUT/existing-curl.txt"
  kill "$(cat "$OUT/existing-php.pid")" || true
}

run_fresh_sqlite
run_existing_sqlite
log "Done. Artifacts in $OUT"