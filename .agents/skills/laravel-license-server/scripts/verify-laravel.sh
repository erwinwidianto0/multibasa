#!/usr/bin/env bash
set -euo pipefail

if [ "$#" -lt 1 ]; then
  echo "Usage: $0 <laravel-directory>"
  exit 1
fi

APP_DIR="$(cd "$1" && pwd)"
PHP_BIN="/Applications/XAMPP/xamppfiles/bin/php"
if [ ! -x "$PHP_BIN" ]; then
  PHP_BIN="$(command -v php)"
fi

FAIL=0
WARN=0

echo "=== [1/5] PHP Syntax Lint (PHP $("$PHP_BIN" -r 'echo PHP_VERSION;')) ==="
PHP_COUNT=0
while IFS= read -r -d '' f; do
  PHP_COUNT=$((PHP_COUNT + 1))
  if ! "$PHP_BIN" -l "$f" >/dev/null 2>&1; then
    echo "FAIL [php -l]: $f"
    "$PHP_BIN" -l "$f" || true
    FAIL=$((FAIL + 1))
  fi
done < <(find "$APP_DIR" -type f -name "*.php" \
  -not -path "*/vendor/*" \
  -not -path "*/node_modules/*" \
  -not -path "*/storage/framework/views/*" \
  -not -path "*/bootstrap/cache/*" \
  -not -path "*/.git/*" -print0)
echo "Checked ${PHP_COUNT} PHP file(s)."

echo "=== [2/5] PHP 8.2 / 8.3 / 8.4+ Deprecation & Compatibility Audit ==="
"$PHP_BIN" -r '
$dir = $argv[1];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
$issues = 0;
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
                    echo "FAIL [PHP 8.4 implicit nullable]: {$path}:{$line}\n";
                    $issues++;
                }
                $param = []; $check = false;
                if ($depth === 0) break;
            }
        }
        if (is_array($tokens[$i]) && $tokens[$i][0] === T_DOLLAR_OPEN_CURLY_BRACES) {
            echo "FAIL [PHP 8.2 deprecated \${var}]: {$path}:{$tokens[$i][2]}\n";
            $issues++;
        }
        if (is_array($tokens[$i]) && $tokens[$i][0] === T_STRING && in_array(strtolower($tokens[$i][1]), ["utf8_encode", "utf8_decode", "strftime", "gmstrftime", "create_function"], true)) {
            $nx = $i + 1;
            while ($nx < $n && is_array($tokens[$nx]) && $tokens[$nx][0] === T_WHITESPACE) $nx++;
            if ($nx < $n && $tokens[$nx] === "(") {
                echo "FAIL [Deprecated PHP function {$tokens[$i][1]}()]: {$path}:{$tokens[$i][2]}\n";
                $issues++;
            }
        }
    }
}
exit($issues > 0 ? 1 : 0);
' "$APP_DIR" || FAIL=$((FAIL + 1))

echo "=== [3/5] Laravel Security & Best Practices Audit ==="
# 1. No direct env() calls outside config/
if [ -d "$APP_DIR/app" ] && grep -rnE "\benv\s*\(" "$APP_DIR/app" --include="*.php"; then
  echo "FAIL [Direct env() call inside app/ — use config() instead so config:cache works]"
  FAIL=$((FAIL + 1))
fi

# 2. No ABSPATH / $wpdb WordPress leakage inside Laravel
if [ -d "$APP_DIR/app" ] && grep -rnE "(defined\(\s*'ABSPATH'|\\\$wpdb->)" "$APP_DIR/app" --include="*.php"; then
  echo "FAIL [WordPress ABSPATH/wpdb code leaked into Laravel app/]"
  FAIL=$((FAIL + 1))
fi

# 3. Potential SQL injection in raw queries
if [ -d "$APP_DIR/app" ] && grep -rnE "(DB::raw|whereRaw|selectRaw|orderByRaw)\s*\(\s*\"[^\"]*\\\$" "$APP_DIR/app" --include="*.php"; then
  echo "FAIL [Potential SQL injection: variable interpolated inside raw DB query — use bindings]"
  FAIL=$((FAIL + 1))
fi

# 4. Forbidden dangerous execution functions
if [ -d "$APP_DIR/app" ] && grep -rnE "\b(eval|exec|shell_exec|system|passthru|proc_open|unserialize)\s*\(" "$APP_DIR/app" --include="*.php"; then
  echo "FAIL [Forbidden dangerous PHP function detected in app/]"
  FAIL=$((FAIL + 1))
fi

# 5. Pro .zip archives MUST NOT live in public/
if [ -d "$APP_DIR/public" ] && find "$APP_DIR/public" -type f -name "*.zip" | grep -q .; then
  echo "FAIL [Release .zip found inside public/ — move strictly to storage/app/private/releases/]"
  FAIL=$((FAIL + 1))
fi

# 6. Warn on unescaped Blade output
if [ -d "$APP_DIR/resources/views" ] && grep -rnE "\{!!\s*\\\$" "$APP_DIR/resources/views" --include="*.blade.php"; then
  echo "WARN [Unescaped Blade {!! \$var !!} found — verify trusted/sanitized HTML]"
  WARN=$((WARN + 1))
fi

echo "=== [4/5] Hardcoded Secrets & Debug Leftovers Scan ==="
if grep -rnE "AIza[0-9A-Za-z_-]{35}|sk-(proj-|live-|test-)?[A-Za-z0-9_-]{32,}|sk_live_[A-Za-z0-9]{20,}|(SB-)?Mid-server-[A-Za-z0-9_-]{16,}|xnd_production_[A-Za-z0-9_-]{20,}" "$APP_DIR" \
  --exclude=".env" --exclude-dir=vendor --exclude-dir=node_modules --exclude-dir=storage --exclude-dir=.git; then
  echo "FAIL [Potential hardcoded secret key detected outside .env!]"
  FAIL=$((FAIL + 1))
fi

if [ -d "$APP_DIR/app" ] && grep -rnE "\b(dd|dump|var_dump|print_r)\s*\(" "$APP_DIR/app" --include="*.php"; then
  echo "WARN [Debug helper detected in app/ — remove before release]"
  WARN=$((WARN + 1))
fi

echo "=== [5/5] Laravel Test Suite Check ==="
if [ -f "$APP_DIR/artisan" ] && [ -d "$APP_DIR/vendor" ]; then
  (cd "$APP_DIR" && "$PHP_BIN" artisan test) || FAIL=$((FAIL + 1))
else
  echo "SKIP: artisan/vendor not bootstrapped yet."
fi

echo "----------------------------------------"
echo "Laravel Audit Summary: ${FAIL} failure(s), ${WARN} warning(s)."
if [ "$FAIL" -gt 0 ]; then
  exit 1
fi
exit 0
