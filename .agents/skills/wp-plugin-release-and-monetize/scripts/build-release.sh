#!/usr/bin/env bash
set -euo pipefail

if [ "$#" -lt 1 ]; then
  echo "Usage: $0 <plugin-directory> [output-directory] [--edition=free|pro|both] [--update-uri=https://license.example.com/]"
  exit 1
fi

PLUGIN_DIR="$(cd "$1" && pwd)"
OUT_DIR=""
EDITION="pro"
UPDATE_URI="https://license.example.com/"

for arg in "${@:2}"; do
  case "$arg" in
    --edition=free) EDITION="free" ;;
    --edition=pro)  EDITION="pro" ;;
    --edition=both) EDITION="both" ;;
    --update-uri=*) UPDATE_URI="${arg#--update-uri=}" ;;
    *)
      if [ -z "$OUT_DIR" ]; then
        OUT_DIR="$arg"
      fi
      ;;
  esac
done

# Auto-detect main plugin bootstrap file & real plugin slug (works even if source dir is named "plugin/")
MAIN_FILE=""
for candidate in "$PLUGIN_DIR"/*.php; do
  [ -f "$candidate" ] || continue
  if grep -qE '^\s*\*\s*Plugin Name:' "$candidate"; then
    MAIN_FILE="$candidate"
    break
  fi
done

if [ -z "$MAIN_FILE" ]; then
  echo "ERROR: No main plugin PHP file containing 'Plugin Name:' found in $PLUGIN_DIR"
  exit 1
fi

MAIN_BASENAME="$(basename "$MAIN_FILE")"
DETECTED_DOMAIN="$(grep -m1 -iE '^\s*\*\s*Text Domain:' "$MAIN_FILE" | awk -F':' '{print $2}' | tr -d '[:space:]' || true)"
PLUGIN_SLUG="${DETECTED_DOMAIN:-${MAIN_BASENAME%.php}}"

OUT_DIR="${OUT_DIR:-$(dirname "$PLUGIN_DIR")/dist}"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
VERIFIER="${SCRIPT_DIR}/../../wp-ai-translator-builder/scripts/verify-plugin.sh"
POT_EXTRACTOR="${SCRIPT_DIR}/../../wp-ai-translator-builder/scripts/extract-pot.sh"

echo "Detected plugin: slug=${PLUGIN_SLUG}, main=${MAIN_BASENAME}"

echo "=== Step 1: Running Pre-Release Security & PHP 8.0-8.4+ Audit ==="
if [ -x "$VERIFIER" ]; then
  bash "$VERIFIER" "$PLUGIN_DIR"
else
  echo "WARNING: verify-plugin.sh not found at $VERIFIER"
fi

echo "=== Step 2: Updating .pot Translation Catalog & Building Frontend Assets ==="
if [ -x "$POT_EXTRACTOR" ]; then
  bash "$POT_EXTRACTOR" "$PLUGIN_DIR" "$PLUGIN_SLUG"
fi
if [ -f "$PLUGIN_DIR/package.json" ] && [ -d "$PLUGIN_DIR/node_modules" ]; then
  (cd "$PLUGIN_DIR" && npm run build)
fi

VERSION="$(grep -m1 -iE '^\s*\*\s*Version:' "$MAIN_FILE" | awk -F':' '{print $2}' | tr -d '[:space:]' || echo '1.0.0')"
REQ_WP="$(grep -m1 -iE '^\s*\*\s*Requires at least:' "$MAIN_FILE" | awk -F':' '{print $2}' | tr -d '[:space:]' || echo '6.4')"
REQ_PHP="$(grep -m1 -iE '^\s*\*\s*Requires PHP:' "$MAIN_FILE" | awk -F':' '{print $2}' | tr -d '[:space:]' || echo '8.0')"
mkdir -p "$OUT_DIR"
OUT_DIR="$(cd "$OUT_DIR" && pwd)"

build_one() {
  local ed="$1"
  local stage_root
  stage_root="$(mktemp -d)"

  # CRITICAL WordPress.org anti-overwrite protection:
  # Free uses <slug>/<slug>.php (WordPress.org updates)
  # Pro uses <slug>-pro/<slug>-pro.php + Update URI header (prevents WP.org from overwriting Pro with Free!)
  local dist_slug="$PLUGIN_SLUG"
  if [ "$ed" = "pro" ]; then
    dist_slug="${PLUGIN_SLUG}-pro"
  fi

  local stage_plugin="${stage_root}/${dist_slug}"
  mkdir -p "$stage_plugin"

  local extra_excludes=()
  if [ "$ed" = "free" ]; then
    # WordPress.org Guideline #5 compliance: strip all Pro PHP & compiled Pro JS from Free .zip
    extra_excludes+=(--exclude='src/Pro' --exclude='assets/src/pro' --exclude='assets/build/pro')
  fi

  rsync -a \
    --exclude='.git' \
    --exclude='.gitignore' \
    --exclude='.distignore' \
    --exclude='.pcpignore' \
    --exclude='node_modules' \
    --exclude='assets/src' \
    --exclude='tests' \
    --exclude='phpunit.xml*' \
    --exclude='phpcs.xml*' \
    --exclude='phpstan.neon' \
    --exclude='composer.json' \
    --exclude='composer.lock' \
    --exclude='package.json' \
    --exclude='package-lock.json' \
    --exclude='*.log' \
    --exclude='.DS_Store' \
    ${extra_excludes[@]+"${extra_excludes[@]}"} \
    "$PLUGIN_DIR/" "$stage_plugin/"

  if [ "$ed" = "pro" ]; then
    local staged_main="${stage_plugin}/${MAIN_BASENAME}"
    local pro_main="${stage_plugin}/${dist_slug}.php"
    if [ "$staged_main" != "$pro_main" ] && [ -f "$staged_main" ]; then
      mv "$staged_main" "$pro_main"
    fi
    # Inject Update URI header (WP 5.8+ standard) without hardcoding "Pro" in Plugin Name
    # so the all-in-one package displays cleanly as MultiBasa (Free) until a Pro license is activated.
    python3 - "$pro_main" "$UPDATE_URI" <<'PY'
import re, sys
path, uri = sys.argv[1], sys.argv[2]
txt = open(path, encoding="utf-8").read()
if not re.search(r'^\s*\*\s*Update URI:', txt, re.M):
    txt = re.sub(r'(^\s*\*\s*Text Domain:.*$)', r'\1\n * Update URI:        ' + uri, txt, count=1, flags=re.M)
txt = re.sub(
    r'^\s*\*\s*Description:.*$',
    ' * Description:       Production-grade Bring-Your-Own-Key (BYOK) AI translation plugin for WordPress, Gutenberg, Elementor, WooCommerce, SEO metadata, and .po/.mo/.l10n.php strings.',
    txt,
    count=1,
    flags=re.M,
)
open(path, "w", encoding="utf-8").write(txt)
PY
  fi

  local zip_name="${dist_slug}-${VERSION}.zip"
  local zip_path="${OUT_DIR%/}/${zip_name}"
  rm -f "$zip_path"

  (cd "$stage_root" && zip -rq "$zip_path" "$dist_slug")
  unzip -t "$zip_path" >/dev/null

  local sha256
  sha256="$(shasum -a 256 "$zip_path" | awk '{print $1}')"
  echo "SUCCESS [${ed}]: ${zip_path} ($(du -h "$zip_path" | awk '{print $1}')) sha256=${sha256}"

  if [ "$ed" = "free" ]; then
    # Auto-sync freshly built Free .zip into sibling Laravel dist/ so standalone deploys stay 1:1.
    local free_laravel_dir
    free_laravel_dir="$(dirname "$OUT_DIR")/Laravel"
    if [ -f "${free_laravel_dir}/artisan" ]; then
      mkdir -p "${free_laravel_dir}/dist"
      cp -f "$zip_path" "${free_laravel_dir}/dist/${zip_name}"
      echo "SYNCED [free]: ${free_laravel_dir}/dist/${zip_name}"
    fi
  fi

  if [ "$ed" = "pro" ]; then
    jq -n \
      --arg slug "$dist_slug" \
      --arg core_slug "$PLUGIN_SLUG" \
      --arg version "$VERSION" \
      --arg zip_file "$zip_name" \
      --arg sha256 "$sha256" \
      --arg req_wp "$REQ_WP" \
      --arg req_php "$REQ_PHP" \
      --arg built_at "$(date -u +"%Y-%m-%dT%H:%M:%SZ")" \
      '{
        plugin_slug: $slug,
        core_slug: $core_slug,
        edition: "pro",
        version: $version,
        zip_file: $zip_file,
        sha256: $sha256,
        requires_wp: $req_wp,
        requires_php: $req_php,
        built_at: $built_at
      }' > "${OUT_DIR%/}/release-manifest.json"
    echo "MANIFEST: ${OUT_DIR%/}/release-manifest.json"

    # Auto-sync freshly built Pro .zip into sibling Laravel dist & private releases storage & DB if present in monorepo.
    local laravel_dir
    laravel_dir="$(dirname "$OUT_DIR")/Laravel"
    if [ -f "${laravel_dir}/artisan" ]; then
      mkdir -p "${laravel_dir}/dist"
      cp -f "$zip_path" "${laravel_dir}/dist/${zip_name}"
      [ -f "${OUT_DIR%/}/release-manifest.json" ] && cp -f "${OUT_DIR%/}/release-manifest.json" "${laravel_dir}/dist/release-manifest.json"
      mkdir -p "${laravel_dir}/storage/app/private/releases"
      cp -f "$zip_path" "${laravel_dir}/storage/app/private/releases/${zip_name}"
      local php_bin="/Applications/XAMPP/xamppfiles/bin/php"
      [ -x "$php_bin" ] || php_bin="$(command -v php || true)"
      if [ -n "$php_bin" ]; then
        (cd "$laravel_dir" && "$php_bin" artisan multibasa:sync-release) || true
      fi
    fi
  fi

  rm -rf "$stage_root"
}

echo "=== Step 3: Building Edition(s): ${EDITION} ==="
if [ "$EDITION" = "both" ]; then
  build_one "free"
  build_one "pro"
else
  build_one "$EDITION"
fi
