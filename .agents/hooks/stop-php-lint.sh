#!/usr/bin/env bash
set -euo pipefail

# Read JSON from stdin with a 1s non-blocking guard so manual/shell calls never hang waiting for EOF.
if [ -t 0 ]; then
  INPUT="{}"
else
  INPUT="$(python3 -c 'import select,sys; r,_,_=select.select([sys.stdin],[],[],1.0); sys.stdout.write(sys.stdin.read() if r else "{}")' 2>/dev/null || echo "{}")"
fi
[ -z "${INPUT// }" ] && INPUT="{}"
CONTINUATION="$(printf '%s' "$INPUT" | jq -r '.continuationActive // false')"
REASON="$(printf '%s' "$INPUT" | jq -r '.terminationReason // ""')"
CWD="$(printf '%s' "$INPUT" | jq -r '.cwd // ""')"

# Avoid infinite loops or firing on non-normal stops
if [ "$CONTINUATION" = "true" ] || [ "$REASON" != "NO_TOOL_CALL" ] || [ -z "$CWD" ] || [ ! -d "$CWD" ]; then
  printf '{"decision":"allow"}\n'
  exit 0
fi

PHP_BIN="/Applications/XAMPP/xamppfiles/bin/php"
if [ ! -x "$PHP_BIN" ]; then
  PHP_BIN="$(command -v php || true)"
fi

if [ -z "$PHP_BIN" ]; then
  printf '{"decision":"allow"}\n'
  exit 0
fi

# Collect ONLY our own PHP directories (exclude WordPress core, Akismet, vendor, node_modules, compiled views)
TARGET_DIRS=()
[ -d "${CWD}/.agents" ] && TARGET_DIRS+=("${CWD}/.agents")
[ -d "${CWD}/plugin" ] && TARGET_DIRS+=("${CWD}/plugin")
for lsub in app routes config database tests; do
  [ -d "${CWD}/Laravel/${lsub}" ] && TARGET_DIRS+=("${CWD}/Laravel/${lsub}")
  [ -d "${CWD}/license-server/${lsub}" ] && TARGET_DIRS+=("${CWD}/license-server/${lsub}")
done
if [ -d "${CWD}/wordpress/wp-content/plugins" ]; then
  for pdir in "${CWD}/wordpress/wp-content/plugins"/multibasa*; do
    [ -d "$pdir" ] || continue
    TARGET_DIRS+=("$pdir")
  done
fi

ERRORS=""
if [ "${#TARGET_DIRS[@]}" -gt 0 ]; then
  while IFS= read -r -d '' phpfile; do
    if ! LINT_OUT="$("$PHP_BIN" -l "$phpfile" 2>&1)"; then
      ERRORS="${ERRORS}${phpfile}: ${LINT_OUT}"$'\n'
    fi
  done < <(find "${TARGET_DIRS[@]}" -type f -name "*.php" \
    -not -path "*/vendor/*" \
    -not -path "*/node_modules/*" \
    -not -path "*/storage/framework/views/*" \
    -not -path "*/bootstrap/cache/*" \
    -not -path "*/.git/*" \
    -print0 2>/dev/null)

  # Fast PHP 8.2/8.4 deprecation check across our own PHP files
  COMPAT_OUT="$("$PHP_BIN" -r '
$dirs = array_slice($argv, 1);
foreach ($dirs as $dir) {
    if (!is_dir($dir)) continue;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if ($file->getExtension() !== "php") continue;
        $path = $file->getPathname();
        if (preg_match("#/(vendor|node_modules|\.git|storage/framework/views|bootstrap/cache)/#", $path)) continue;
        $tokens = token_get_all((string) file_get_contents($path));
        $n = count($tokens);
        for ($i = 0; $i < $n; $i++) {
            if (is_array($tokens[$i]) && ($tokens[$i][0] === T_FUNCTION || $tokens[$i][0] === T_FN)) {
                $j = $i + 1;
                while ($j < $n && $tokens[$j] !== "(") $j++;
                $depth = 0; $param = [];
                for ($k = $j; $k < $n; $k++) {
                    $t = $tokens[$k];
                    if ($t === "(") { $depth++; if ($depth === 1) continue; }
                    elseif ($t === ")") { $depth--; if ($depth === 0) $check = true; }
                    if ($depth === 1 && $t === ",") { $check = true; }
                    elseif (empty($check)) { $param[] = $t; continue; }
                    $hasType = false; $hasNullable = false; $hasNullDefault = false; $line = 0; $seenEq = false;
                    foreach ($param as $pt) {
                        if ($pt === "?") $hasNullable = true;
                        elseif ($pt === "=") $seenEq = true;
                        elseif (is_array($pt)) {
                            if ($line === 0) $line = $pt[2];
                            if (!$seenEq && in_array($pt[0], [T_STRING, T_ARRAY, T_CALLABLE, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED], true)) {
                                $hasType = true;
                                if (in_array(strtolower($pt[1]), ["mixed", "null"], true)) $hasNullable = true;
                            }
                            if ($seenEq && $pt[0] === T_STRING && strtolower($pt[1]) === "null") $hasNullDefault = true;
                        } elseif (!$seenEq && $pt === "|") {
                            foreach ($param as $ut) {
                                if (is_array($ut) && $ut[0] === T_STRING && strtolower($ut[1]) === "null") $hasNullable = true;
                            }
                        }
                    }
                    if ($hasType && !$hasNullable && $hasNullDefault) {
                        echo "PHP 8.4 implicit nullable: {$path}:{$line}\n";
                    }
                    $param = []; $check = false;
                    if ($depth === 0) break;
                }
            }
            if (is_array($tokens[$i]) && $tokens[$i][0] === T_DOLLAR_OPEN_CURLY_BRACES) {
                echo "PHP 8.2 deprecated \${var}: {$path}:{$tokens[$i][2]}\n";
            }
            if (is_array($tokens[$i]) && $tokens[$i][0] === T_STRING && in_array(strtolower($tokens[$i][1]), ["utf8_encode", "utf8_decode", "strftime", "gmstrftime"], true)) {
                $nx = $i + 1;
                while ($nx < $n && is_array($tokens[$nx]) && $tokens[$nx][0] === T_WHITESPACE) $nx++;
                if ($nx < $n && $tokens[$nx] === "(") {
                    echo "Deprecated PHP function {$tokens[$i][1]}(): {$path}:{$tokens[$i][2]}\n";
                }
            }
            if (is_array($tokens[$i]) && $tokens[$i][0] === T_CONSTANT_ENCAPSED_STRING && stripos($tokens[$i][1], "HTML-ENTITIES") !== false) {
                echo "PHP 8.2 deprecated HTML-ENTITIES: {$path}:{$tokens[$i][2]}\n";
            }
        }
    }
}
' "${TARGET_DIRS[@]}" 2>&1 || true)"

  if [ -n "$COMPAT_OUT" ]; then
    ERRORS="${ERRORS}${COMPAT_OUT}"$'\n'
  fi
fi

if [ -n "$ERRORS" ]; then
  jq -n --arg r "PHP syntax or PHP 8.2-8.4+ compatibility errors detected in workspace. Fix these before completing:\n${ERRORS}" '{
    decision: "continue",
    reason: $r
  }'
  exit 0
fi

# Zero-Miss Roadmap Sync Gate
ROADMAP_MD="${CWD}/.agents/ROADMAP-A-TO-Z.md"
ROADMAP_HTML="${CWD}/roadmap.html"
SYNC_SCRIPT="${CWD}/.agents/scripts/sync-roadmap-html.py"
if [ -f "$ROADMAP_MD" ] && [ -f "$SYNC_SCRIPT" ]; then
  if [ ! -f "$ROADMAP_HTML" ] || [ "$ROADMAP_MD" -nt "$ROADMAP_HTML" ]; then
    python3 "$SYNC_SCRIPT" "$ROADMAP_MD" "$ROADMAP_HTML" >/dev/null 2>&1 || true
  fi

  STALE_SRC=""
  CHECK_DIRS=()
  [ -d "${CWD}/plugin" ] && CHECK_DIRS+=("${CWD}/plugin")
  [ -d "${CWD}/Laravel/app" ] && CHECK_DIRS+=("${CWD}/Laravel/app" "${CWD}/Laravel/routes" "${CWD}/Laravel/database" "${CWD}/Laravel/resources")
  [ -d "${CWD}/license-server/app" ] && CHECK_DIRS+=("${CWD}/license-server/app" "${CWD}/license-server/routes" "${CWD}/license-server/database" "${CWD}/license-server/resources")
  if [ -d "${CWD}/wordpress/wp-content/plugins" ]; then
    for pdir in "${CWD}/wordpress/wp-content/plugins"/multibasa*; do
      [ -d "$pdir" ] || continue
      CHECK_DIRS+=("$pdir")
    done
  fi

  for appdir in ${CHECK_DIRS[@]+"${CHECK_DIRS[@]}"}; do
    if [ -d "$appdir" ]; then
      FOUND="$(find "$appdir" -type f \
        \( -name "*.php" -o -name "*.js" -o -name "*.jsx" -o -name "*.ts" -o -name "*.tsx" -o -name "*.css" -o -name "*.scss" -o -name "*.blade.php" \) \
        -not -path "*/vendor/*" \
        -not -path "*/node_modules/*" \
        -not -path "*/assets/build/*" \
        -not -path "*/public/build/*" \
        -not -path "*/storage/*" \
        -not -path "*/bootstrap/cache/*" \
        -newer "$ROADMAP_MD" 2>/dev/null | /usr/bin/head -n 3 || true)"
      if [ -n "$FOUND" ]; then
        STALE_SRC="${STALE_SRC}${FOUND}"$'\n'
      fi
    fi
  done

  if [ -n "$STALE_SRC" ]; then
    jq -n --arg r "PENTING (Zero-Miss Progress Rule): Ada kode baru/diubah di plugin WordPress atau Laravel/ yang lebih baru dari .agents/ROADMAP-A-TO-Z.md. Wajib perbarui checkbox progress ([~] atau [x]) di .agents/ROADMAP-A-TO-Z.md dan pastikan roadmap.html tersinkronisasi sebelum menyelesaikan turn!\nFile terbaru:\n${STALE_SRC}" '{
      decision: "continue",
      reason: $r
    }'
    exit 0
  fi
fi

printf '{"decision":"allow"}\n'
