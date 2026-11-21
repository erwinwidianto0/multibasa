#!/usr/bin/env bash
set -euo pipefail

if [ "$#" -lt 1 ]; then
  echo "Usage: $0 <plugin-directory>"
  exit 1
fi

PLUGIN_DIR="${1%/}"
if [ ! -d "$PLUGIN_DIR" ]; then
  echo "ERROR: Directory not found: $PLUGIN_DIR"
  exit 1
fi

PHP_BIN="/Applications/XAMPP/xamppfiles/bin/php"
if [ ! -x "$PHP_BIN" ]; then
  PHP_BIN="$(command -v php)"
fi

FAIL=0
WARN=0

echo "=== [1/6] PHP Syntax Lint (PHP $("$PHP_BIN" -r 'echo PHP_VERSION;')) ==="
PHP_COUNT=0
while IFS= read -r -d '' f; do
  PHP_COUNT=$((PHP_COUNT + 1))
  if ! "$PHP_BIN" -l "$f" >/dev/null 2>&1; then
    echo "FAIL [php -l]: $f"
    "$PHP_BIN" -l "$f" || true
    FAIL=$((FAIL + 1))
  fi
done < <(find "$PLUGIN_DIR" -type f -name "*.php" \
  -not -path "*/vendor/*" -not -path "*/node_modules/*" -not -path "*/.git/*" -print0)
echo "Checked ${PHP_COUNT} PHP file(s)."

echo "=== [2/6] PHP 8.2 / 8.3 / 8.4+ Deprecation & Compatibility Audit ==="
"$PHP_BIN" -r '
$dir = $argv[1];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
$issues = 0;
foreach ($it as $file) {
    if ($file->getExtension() !== "php") continue;
    $path = $file->getPathname();
    if (preg_match("#/(vendor|node_modules|\.git)/#", $path)) continue;
    $code = file_get_contents($path);
    $tokens = token_get_all($code);
    $n = count($tokens);

    // 1. Detect PHP 8.4 deprecated implicit nullable parameters: function foo(Type $x = null)
    for ($i = 0; $i < $n; $i++) {
        if (is_array($tokens[$i]) && ($tokens[$i][0] === T_FUNCTION || $tokens[$i][0] === T_FN)) {
            $j = $i + 1;
            while ($j < $n && $tokens[$j] !== "(") $j++;
            $depth = 0;
            $param = [];
            for ($k = $j; $k < $n; $k++) {
                $t = $tokens[$k];
                if ($t === "(") { $depth++; if ($depth === 1) continue; }
                elseif ($t === ")") { $depth--; if ($depth === 0) { $check = true; } }
                if ($depth === 1 && $t === ",") { $check = true; }
                else if (empty($check)) { $param[] = $t; continue; }

                // Inspect collected parameter tokens
                $hasType = false; $hasNullable = false; $hasNullDefault = false; $line = 0;
                $seenEq = false;
                foreach ($param as $pt) {
                    if ($pt === "?") $hasNullable = true;
                    elseif ($pt === "=") $seenEq = true;
                    elseif (is_array($pt)) {
                        if ($line === 0) $line = $pt[2];
                        if (!$seenEq && in_array($pt[0], [T_STRING, T_ARRAY, T_CALLABLE, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED], true)) {
                            $hasType = true;
                            if (strtolower($pt[1]) === "mixed" || strtolower($pt[1]) === "null") $hasNullable = true;
                        }
                        if ($seenEq && $pt[0] === T_STRING && strtolower($pt[1]) === "null") {
                            $hasNullDefault = true;
                        }
                    } elseif (!$seenEq && $pt === "|") {
                        // Union type check: see if null is in union
                        foreach ($param as $ut) {
                            if (is_array($ut) && $ut[0] === T_STRING && strtolower($ut[1]) === "null") {
                                $hasNullable = true;
                            }
                        }
                    }
                }
                if ($hasType && !$hasNullable && $hasNullDefault) {
                    echo "FAIL [PHP 8.4 implicit nullable]: {$path}:{$line}\n";
                    $issues++;
                }
                $param = [];
                $check = false;
                if ($depth === 0) break;
            }
        }

        // 2. Detect PHP 8.2 deprecated ${var} interpolation
        if (is_array($tokens[$i]) && $tokens[$i][0] === T_DOLLAR_OPEN_CURLY_BRACES) {
            echo "FAIL [PHP 8.2 deprecated \${var}]: {$path}:{$tokens[$i][2]}\n";
            $issues++;
        }

        // 3. Detect deprecated PHP functions (skipping comments/docblocks)
        if (is_array($tokens[$i]) && $tokens[$i][0] === T_STRING) {
            $fn = strtolower($tokens[$i][1]);
            if (in_array($fn, ["utf8_encode", "utf8_decode", "strftime", "gmstrftime", "create_function"], true)) {
                $next = $i + 1;
                while ($next < $n && is_array($tokens[$next]) && $tokens[$next][0] === T_WHITESPACE) {
                    $next++;
                }
                if ($next < $n && $tokens[$next] === "(") {
                    echo "FAIL [Deprecated PHP function {$tokens[$i][1]}()]: {$path}:{$tokens[$i][2]}\n";
                    $issues++;
                }
            }
        }

        // 4. Detect PHP 8.2 deprecated HTML-ENTITIES string literal (skipping comments)
        if (is_array($tokens[$i]) && $tokens[$i][0] === T_CONSTANT_ENCAPSED_STRING) {
            if (stripos($tokens[$i][1], "HTML-ENTITIES") !== false) {
                echo "FAIL [PHP 8.2 deprecated HTML-ENTITIES]: {$path}:{$tokens[$i][2]}\n";
                $issues++;
            }
        }
    }
}
exit($issues > 0 ? 1 : 0);
' "$PLUGIN_DIR" || FAIL=$((FAIL + 1))

echo "=== [3/6] WordPress Security, SQL, Superglobals & WP 6.7+ Audit ==="
while IFS= read -r -d '' f; do
  BASENAME="$(basename "$f")"
  if [ "$BASENAME" = "uninstall.php" ] || [ "$BASENAME" = "index.php" ] || [[ "$BASENAME" == *.asset.php ]]; then
    continue
  fi
  if ! grep -qE "defined\(\s*'ABSPATH'\s*\)" "$f"; then
    echo "FAIL [Missing ABSPATH guard]: $f"
    FAIL=$((FAIL + 1))
  fi
done < <(find "$PLUGIN_DIR" -type f -name "*.php" \
  -not -path "*/vendor/*" -not -path "*/node_modules/*" -not -path "*/tests/*" -not -path "*/.git/*" -print0)

if grep -rnE "\b(eval|exec|shell_exec|system|passthru|proc_open|unserialize)\s*\(" "$PLUGIN_DIR" \
  --include="*.php" --exclude-dir=vendor --exclude-dir=node_modules --exclude-dir=tests; then
  echo "FAIL [Forbidden dangerous PHP function detected]"
  FAIL=$((FAIL + 1))
fi

# Detect unprepared dynamic $wpdb queries (variable interpolated directly inside query call without prepare or phpcs:ignore)
"$PHP_BIN" -r '
$dir = $argv[1];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
$fails = 0; $warns = 0;
foreach ($it as $file) {
    if ($file->getExtension() !== "php") continue;
    $path = $file->getPathname();
    if (preg_match("#/(vendor|node_modules|tests|\.git)/#", $path)) continue;
    $lines = file($path);
    foreach ($lines as $idx => $line) {
        $ln = $idx + 1;
        $prev = $idx > 0 ? $lines[$idx - 1] : "";
        if (str_contains($line, "phpcs:ignore") || str_contains($prev, "phpcs:ignore")) continue;

        // Raw $wpdb query with variable interpolation and no prepare()
        if (preg_match("/\\\$wpdb->(query|get_results|get_row|get_var|get_col)\s*\(\s*\"[^\"]*\\\$/", $line) && !str_contains($line, "prepare(")) {
            echo "FAIL [Potential unprepared SQL]: {$path}:{$ln}\n";
            $fails++;
        }

        // Raw superglobal read without wp_unslash or isset/empty check
        if (preg_match("/\\\$(_POST|_GET|_REQUEST)\s*\[/", $line) && !preg_match("/(wp_unslash|isset\s*\(|empty\s*\()/", $line)) {
            echo "WARN [Superglobal used without wp_unslash() on same line — verify sanitization]: {$path}:{$ln}\n";
            $warns++;
        }

        // Direct echo of superglobal
        if (preg_match("/\becho\b.*\\\$(_POST|_GET|_REQUEST|_SERVER)\b/", $line)) {
            echo "FAIL [Unescaped superglobal echo]: {$path}:{$ln}\n";
            $fails++;
        }
    }

    // WP 6.7+ trap: load_plugin_textdomain inside plugins_loaded callback
    $full = implode("", $lines);
    if (preg_match("/add_action\s*\(\s*[\x27\"]plugins_loaded[\x27\"][\s\S]{0,400}load_plugin_textdomain\s*\(/", $full)) {
        echo "FAIL [WP 6.7+ _doing_it_wrong: load_plugin_textdomain() called inside plugins_loaded — move to init hook]: {$path}\n";
        $fails++;
    }
}
exit($fails > 0 ? 1 : 0);
' "$PLUGIN_DIR" || FAIL=$((FAIL + 1))

if grep -rnE "permission_callback['\"]?\s*=>\s*['\"]__return_true['\"]" "$PLUGIN_DIR" \
  --include="*.php" --exclude-dir=vendor --exclude-dir=node_modules; then
  echo "WARN [Public REST endpoint using __return_true — verify it is intentionally read-only public]"
  WARN=$((WARN + 1))
fi

echo "=== [4/6] Debug Leftovers & Hardcoded Secret Scan ==="
if grep -rnE "\b(var_dump|print_r|dd|console\.log)\s*\(" "$PLUGIN_DIR" \
  --include="*.php" --include="*.js" --include="*.jsx" --include="*.ts" --include="*.tsx" \
  --exclude-dir=vendor --exclude-dir=node_modules --exclude-dir=build --exclude-dir=tests; then
  echo "WARN [Debug statement detected — remove before release]"
  WARN=$((WARN + 1))
fi

if grep -rnE "AIza[0-9A-Za-z_-]{35}|sk-(proj-|live-|test-)?[A-Za-z0-9_-]{32,}|[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}:fx" "$PLUGIN_DIR" \
  --exclude-dir=vendor --exclude-dir=node_modules --exclude-dir=.git; then
  echo "FAIL [Potential hardcoded API key detected!]"
  FAIL=$((FAIL + 1))
fi

echo "=== [5/6] WordPress.org Structure Check ==="
if [ ! -f "$PLUGIN_DIR/readme.txt" ]; then
  echo "WARN [Missing readme.txt]"
  WARN=$((WARN + 1))
elif ! grep -qi "Third-Party\|External Services\|Privacy" "$PLUGIN_DIR/readme.txt"; then
  echo "WARN [readme.txt should include Third-Party Services disclosure for WordPress.org]"
  WARN=$((WARN + 1))
fi

if [ ! -f "$PLUGIN_DIR/uninstall.php" ]; then
  echo "WARN [Missing uninstall.php]"
  WARN=$((WARN + 1))
fi

echo "=== [6/6] Frontend Build Check ==="
if [ -f "$PLUGIN_DIR/package.json" ] && [ -d "$PLUGIN_DIR/assets/src" ]; then
  if [ ! -d "$PLUGIN_DIR/assets/build" ] || [ -z "$(ls -A "$PLUGIN_DIR/assets/build" 2>/dev/null || true)" ]; then
    echo "WARN [assets/build is empty — run 'npm run build' before packaging]"
    WARN=$((WARN + 1))
  else
    echo "OK: assets/build populated."
  fi
fi

echo "----------------------------------------"
echo "Audit Summary: ${FAIL} failure(s), ${WARN} warning(s)."
if [ "$FAIL" -gt 0 ]; then
  exit 1
fi
exit 0
