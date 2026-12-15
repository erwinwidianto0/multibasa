#!/usr/bin/env bash
set -euo pipefail

# Stage a verified Free Edition WordPress.org release (trunk + tags/<ver> + assets)
# or assets-only update into the local Subversion working copy (~/multibasa-svn).
# NEVER auto-commits or handles SVN passwords — prints the exact `svn ci` command
# for the user to run interactively in their own terminal.

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO_ROOT="$(cd "${SCRIPT_DIR}/../../../.." && pwd)"

PLUGIN_SLUG="multibasa"
SVN_USERNAME="multibasa"
EXPECTED_SVN_URL="https://plugins.svn.wordpress.org/${PLUGIN_SLUG}"
SVN_DIR="${WP_ORG_SVN_DIR:-${HOME}/multibasa-svn}"
ASSETS_DIR="${REPO_ROOT}/dist/wp-org-assets"

ZIP_PATH=""
ASSETS_ONLY=0
SKIP_ASSETS=0
SKIP_UPDATE=0
DRY_RUN=0
FORCE_RETAG=0
ALLOW_DIRTY=0

usage() {
  cat <<EOF
Usage:
  # Full plugin release (trunk + tags/<VERSION> + WordPress.org assets):
  $0 <path/to/multibasa-X.Y.Z.zip> [--skip-assets] [--skip-update] [--dry-run] [--force-retag] [--allow-dirty] [--svn-dir=PATH] [--assets-dir=PATH]

  # Directory assets-only update (icons, PNG banners, screenshots — skips trunk/tags):
  $0 --assets-only [--skip-update] [--dry-run] [--allow-dirty] [--svn-dir=PATH] [--assets-dir=PATH]

Defaults:
  --svn-dir     ${SVN_DIR}
  --assets-dir  ${ASSETS_DIR}
EOF
}

if [ "$#" -lt 1 ]; then
  usage
  exit 1
fi

for arg in "$@"; do
  case "$arg" in
    --assets-only) ASSETS_ONLY=1 ;;
    --skip-assets) SKIP_ASSETS=1 ;;
    --skip-update) SKIP_UPDATE=1 ;;
    --dry-run)     DRY_RUN=1 ;;
    --force-retag) FORCE_RETAG=1 ;;
    --allow-dirty) ALLOW_DIRTY=1 ;;
    --svn-dir=*)   SVN_DIR="${arg#--svn-dir=}" ;;
    --assets-dir=*) ASSETS_DIR="${arg#--assets-dir=}" ;;
    -h|--help)     usage; exit 0 ;;
    -*)
      echo "ERROR: Unknown flag: ${arg}" >&2
      usage >&2
      exit 1
      ;;
    *)
      if [ -z "$ZIP_PATH" ]; then
        ZIP_PATH="$arg"
      else
        echo "ERROR: Unexpected extra positional argument: ${arg}" >&2
        exit 1
      fi
      ;;
  esac
done

if [ "$ASSETS_ONLY" -eq 0 ] && [ -z "$ZIP_PATH" ]; then
  echo "ERROR: Provide a Free release ZIP path or pass --assets-only." >&2
  usage >&2
  exit 1
fi

if [ "$ASSETS_ONLY" -eq 1 ] && [ -n "$ZIP_PATH" ]; then
  echo "ERROR: Do not pass a ZIP path together with --assets-only." >&2
  exit 1
fi

if ! command -v svn >/dev/null 2>&1; then
  echo "ERROR: Subversion (svn) is not installed. Run: brew install subversion" >&2
  exit 1
fi

if [ ! -d "${SVN_DIR}/.svn" ]; then
  echo "ERROR: SVN working copy not found at ${SVN_DIR}." >&2
  echo "Run: svn co ${EXPECTED_SVN_URL} ${SVN_DIR}" >&2
  exit 1
fi

ACTUAL_SVN_URL="$(svn info --show-item url "$SVN_DIR" 2>/dev/null || true)"
ACTUAL_SVN_URL="${ACTUAL_SVN_URL%/}"
if [ "$ACTUAL_SVN_URL" != "$EXPECTED_SVN_URL" ]; then
  echo "ERROR: SVN working copy URL mismatch." >&2
  echo "  Expected: ${EXPECTED_SVN_URL}" >&2
  echo "  Actual:   ${ACTUAL_SVN_URL:-<none>}" >&2
  exit 1
fi

SVN_DIR="$(cd "$SVN_DIR" && pwd)"

if [ "$DRY_RUN" -eq 0 ]; then
  if [ "$SKIP_UPDATE" -eq 1 ]; then
    echo "=== Step 1: Skipping remote svn update (--skip-update; user will run svn up before svn ci) ==="
  else
    echo "=== Step 1: Updating SVN working copy (${SVN_DIR}) ==="
    if ! svn update --non-interactive "$SVN_DIR"; then
      echo "WARNING: Non-interactive svn update could not verify remote TLS/network in this shell." >&2
      echo "Proceeding locally — make sure to run 'svn up' before 'svn ci' in your interactive terminal." >&2
      SKIP_UPDATE=1
    fi
  fi
else
  echo "=== [DRY-RUN] Verified SVN working copy (${SVN_DIR} -> ${ACTUAL_SVN_URL}) ==="
fi

DIRTY_OUT="$(svn status "$SVN_DIR" || true)"
if [ -n "$DIRTY_OUT" ] && [ "$ALLOW_DIRTY" -eq 0 ]; then
  echo "ERROR: SVN working copy has uncommitted local changes:" >&2
  printf '%s\n' "$DIRTY_OUT" | /usr/bin/head -n 20 >&2
  echo "Commit/revert first or pass --allow-dirty explicitly." >&2
  exit 1
fi

UNPACK_DIR=""
cleanup() {
  if [ -n "$UNPACK_DIR" ] && [ -d "$UNPACK_DIR" ]; then
    rm -rf "$UNPACK_DIR"
  fi
}
trap cleanup EXIT

VERSION=""

if [ "$ASSETS_ONLY" -eq 0 ]; then
  if [ ! -f "$ZIP_PATH" ]; then
    echo "ERROR: ZIP file not found: ${ZIP_PATH}" >&2
    exit 1
  fi
  ZIP_PATH="$(cd "$(dirname "$ZIP_PATH")" && pwd)/$(basename "$ZIP_PATH")"

  echo "=== Step 2: Validating Free Edition ZIP (${ZIP_PATH}) ==="
  unzip -t "$ZIP_PATH" >/dev/null

  UNPACK_DIR="$(mktemp -d)"
  unzip -q "$ZIP_PATH" -d "$UNPACK_DIR"

  SRC_PLUGIN_DIR="${UNPACK_DIR}/${PLUGIN_SLUG}"
  MAIN_PHP="${SRC_PLUGIN_DIR}/${PLUGIN_SLUG}.php"
  README_TXT="${SRC_PLUGIN_DIR}/readme.txt"

  if [ ! -f "$MAIN_PHP" ] || [ ! -f "$README_TXT" ]; then
    echo "ERROR: ZIP must contain top-level ${PLUGIN_SLUG}/${PLUGIN_SLUG}.php and ${PLUGIN_SLUG}/readme.txt." >&2
    exit 1
  fi

  if [ -d "${SRC_PLUGIN_DIR}/src/Pro" ] || [ -d "${SRC_PLUGIN_DIR}/assets/src/pro" ] || [ -d "${SRC_PLUGIN_DIR}/node_modules" ]; then
    echo "ERROR: Free WordPress.org ZIP contains forbidden Pro or dev directory (src/Pro, assets/src/pro, or node_modules)." >&2
    exit 1
  fi

  VERSION="$(grep -m1 -iE '^\s*\*\s*Version:' "$MAIN_PHP" | awk -F':' '{print $2}' | tr -d '[:space:]\r' || true)"
  STABLE_TAG="$(grep -m1 -iE '^Stable tag:' "$README_TXT" | awk -F':' '{print $2}' | tr -d '[:space:]\r' || true)"

  if [ -z "$VERSION" ] || [ -z "$STABLE_TAG" ]; then
    echo "ERROR: Could not extract Version (${VERSION:-empty}) or Stable tag (${STABLE_TAG:-empty})." >&2
    exit 1
  fi

  if [ "$VERSION" != "$STABLE_TAG" ]; then
    echo "ERROR: Version mismatch! ${PLUGIN_SLUG}.php Version (${VERSION}) != readme.txt Stable tag (${STABLE_TAG})." >&2
    exit 1
  fi

  if [ -d "${SVN_DIR}/tags/${VERSION}" ] && [ "$FORCE_RETAG" -eq 0 ]; then
    echo "ERROR: Tag tags/${VERSION} already exists in ${SVN_DIR}." >&2
    echo "Bump Version & Stable tag for a new release, or pass --force-retag only if explicitly intended." >&2
    exit 1
  fi

  echo "Verified ZIP: slug=${PLUGIN_SLUG}, version=${VERSION}, stable_tag=${STABLE_TAG}"

  if [ "$DRY_RUN" -eq 0 ]; then
    echo "=== Step 3: Mirroring ${VERSION} into trunk/ and tags/${VERSION}/ ==="
    rsync -a --delete --exclude='.svn' "${SRC_PLUGIN_DIR}/" "${SVN_DIR}/trunk/"
    mkdir -p "${SVN_DIR}/tags/${VERSION}"
    rsync -a --delete --exclude='.svn' "${SRC_PLUGIN_DIR}/" "${SVN_DIR}/tags/${VERSION}/"
    find "${SVN_DIR}/trunk" "${SVN_DIR}/tags/${VERSION}" -name '.DS_Store' -delete

    if ! diff -rq -x '.svn' "${SVN_DIR}/trunk" "${SVN_DIR}/tags/${VERSION}" >/dev/null; then
      echo "ERROR: trunk/ and tags/${VERSION}/ differ after mirror!" >&2
      diff -rq -x '.svn' "${SVN_DIR}/trunk" "${SVN_DIR}/tags/${VERSION}" >&2
      exit 1
    fi
    echo "Verified: trunk/ and tags/${VERSION}/ are 100% identical."
  else
    echo "[DRY-RUN] Would mirror ${ZIP_PATH} -> ${SVN_DIR}/trunk/ and ${SVN_DIR}/tags/${VERSION}/"
  fi
fi

if [ "$SKIP_ASSETS" -eq 0 ]; then
  if [ ! -d "$ASSETS_DIR" ]; then
    echo "ERROR: Assets directory not found: ${ASSETS_DIR}" >&2
    exit 1
  fi

  # Strict WordPress.org allowlist (explicitly excludes banner.svg & system junk).
  ALLOW_ASSETS=()
  for fixed in icon.svg icon-128x128.png icon-256x256.png banner-772x250.png banner-1544x500.png; do
    if [ -f "${ASSETS_DIR}/${fixed}" ]; then
      ALLOW_ASSETS+=("${ASSETS_DIR}/${fixed}")
    fi
  done
  shopt -s nullglob
  for shot in "${ASSETS_DIR}"/screenshot-*.png; do
    ALLOW_ASSETS+=("$shot")
  done
  shopt -u nullglob

  if [ "${#ALLOW_ASSETS[@]}" -eq 0 ]; then
    echo "ERROR: No allowlisted WordPress.org assets found in ${ASSETS_DIR}." >&2
    exit 1
  fi

  if [ "$DRY_RUN" -eq 0 ]; then
    echo "=== Step 4: Syncing ${#ALLOW_ASSETS[@]} allowlisted assets into assets/ (excluding banner.svg) ==="
    mkdir -p "${SVN_DIR}/assets"
    for f in "${ALLOW_ASSETS[@]}"; do
      cp -f "$f" "${SVN_DIR}/assets/$(basename "$f")"
    done
    # If icon.svg was intentionally removed from dist/wp-org-assets so WP.org serves PNG icons, remove legacy icon.svg too.
    if [ ! -f "${ASSETS_DIR}/icon.svg" ] && [ -f "${SVN_DIR}/assets/icon.svg" ]; then
      rm -f "${SVN_DIR}/assets/icon.svg"
    fi
    rm -f "${SVN_DIR}/assets/banner.svg"
    find "${SVN_DIR}/assets" -name '.DS_Store' -delete
  else
    echo "[DRY-RUN] Would sync ${#ALLOW_ASSETS[@]} allowlisted assets from ${ASSETS_DIR} -> ${SVN_DIR}/assets/:"
    for f in "${ALLOW_ASSETS[@]}"; do
      echo "  - $(basename "$f")"
    done
  fi
fi

if [ "$DRY_RUN" -eq 1 ]; then
  echo ""
  echo "DRY-RUN COMPLETE (no changes written to ${SVN_DIR})."
  exit 0
fi

echo "=== Step 5: Syncing SVN adds, deletes, and asset MIME types ==="
(
  cd "$SVN_DIR"

  # Mark deleted paths (!) with svn rm (re-check each path so parent removal doesn't trip set -e)
  while IFS= read -r del_path; do
    [ -n "$del_path" ] || continue
    if svn status "$del_path" 2>/dev/null | grep -q '^!'; then
      svn rm --force "$del_path" >/dev/null
    fi
  done < <(svn status | awk '/^!/{print substr($0, 9)}')

  # Add untracked paths (?) with svn add --force (re-check in case parent dir was already added)
  while IFS= read -r add_path; do
    [ -n "$add_path" ] || continue
    if svn status "$add_path" 2>/dev/null | grep -q '^\?'; then
      svn add --force "$add_path" >/dev/null
    fi
  done < <(svn status | awk '/^\?/{print substr($0, 9)}')

  if [ "$SKIP_ASSETS" -eq 0 ]; then
    shopt -s nullglob
    pngs=(assets/*.png)
    if [ "${#pngs[@]}" -gt 0 ]; then
      svn propset -q svn:mime-type image/png "${pngs[@]}"
    fi
    if [ -f "assets/icon.svg" ]; then
      svn propset -q svn:mime-type image/svg+xml assets/icon.svg
    fi
    shopt -u nullglob
  fi

  BAD_STAT="$(svn status | grep -E '^[?!~C]' || true)"
  if [ -n "$BAD_STAT" ]; then
    echo "ERROR: Unexpected SVN status entries remain:" >&2
    printf '%s\n' "$BAD_STAT" >&2
    exit 1
  fi

  echo "=== SVN Status Summary ==="
  SUMMARY="$(svn status | awk '{print $1}' | sort | uniq -c || true)"
  if [ -z "$SUMMARY" ]; then
    echo "No changes detected in ${SVN_DIR} (already up to date)."
    exit 0
  fi
  printf '%s\n' "$SUMMARY"
)

COMMIT_MSG="Update WordPress.org directory assets"
if [ "$ASSETS_ONLY" -eq 0 ]; then
  COMMIT_MSG="Release ${VERSION}"
fi

COMMIT_CMD="svn ci -m \"${COMMIT_MSG}\" --username ${SVN_USERNAME}"
if [ "$SKIP_UPDATE" -eq 1 ]; then
  COMMIT_CMD="svn up && ${COMMIT_CMD}"
fi

cat <<EOF

====================================================================
STAGED CLEANLY IN: ${SVN_DIR}
Run this single command in your terminal (enter your SVN Password):

  cd "${SVN_DIR}" && ${COMMIT_CMD}

Never paste your SVN password in chat.
====================================================================
EOF
