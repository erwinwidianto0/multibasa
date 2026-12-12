#!/usr/bin/env bash
set -euo pipefail

if [ "$#" -lt 1 ]; then
  echo "Usage: $0 <plugin-directory> [text-domain]"
  exit 1
fi

PLUGIN_DIR="$(cd "$1" && pwd)"
DETECTED_DOMAIN="$(grep -h -m1 -iE '^\s*\*\s*Text Domain:' "$PLUGIN_DIR"/*.php 2>/dev/null | awk -F':' '{print $2}' | tr -d '[:space:]' || true)"
SLUG="${2:-${DETECTED_DOMAIN:-$(basename "$PLUGIN_DIR")}}"
OUT_POT="${PLUGIN_DIR}/languages/${SLUG}.pot"
mkdir -p "${PLUGIN_DIR}/languages"

# Prefer official WP-CLI i18n make-pot when available.
if command -v wp >/dev/null 2>&1; then
  echo "Extracting .pot with WP-CLI..."
  wp i18n make-pot "$PLUGIN_DIR" "$OUT_POT" --domain="$SLUG" --exclude="node_modules,vendor,tests,assets/build"
  echo "Generated: $OUT_POT"
  exit 0
fi

# Zero-dependency PHP 8.0-8.4+ tokenizer fallback when WP-CLI is not installed.
PHP_BIN="/Applications/XAMPP/xamppfiles/bin/php"
if [ ! -x "$PHP_BIN" ]; then
  PHP_BIN="$(command -v php)"
fi

echo "WP-CLI not found; extracting .pot with pure-PHP tokenizer..."
"$PHP_BIN" -r '
$dir    = $argv[1];
$domain = $argv[2];
$out    = $argv[3];

$simple_fns = ["__", "_e", "esc_html__", "esc_html_e", "esc_attr__", "esc_attr_e"];
$ctx_fns    = ["_x", "_ex", "esc_html_x", "esc_attr_x"];
$plural_fns = ["_n"];

$entries = [];

$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
foreach ($it as $file) {
    if ($file->getExtension() !== "php") continue;
    $path = $file->getPathname();
    if (preg_match("#/(vendor|node_modules|tests|\.git|languages)/#", $path)) continue;
    $rel    = ltrim(str_replace($dir, "", $path), "/");
    $tokens = token_get_all((string) file_get_contents($path));
    $n      = count($tokens);

    for ($i = 0; $i < $n; $i++) {
        if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_STRING) continue;
        $fn = $tokens[$i][1];
        if (!in_array($fn, array_merge($simple_fns, $ctx_fns, $plural_fns), true)) continue;

        $j = $i + 1;
        while ($j < $n && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) $j++;
        if ($j >= $n || $tokens[$j] !== "(") continue;

        // Collect top-level literal string arguments
        $args = [];
        $cur  = "";
        $depth = 0;
        $valid = true;
        for ($k = $j; $k < $n; $k++) {
            $t = $tokens[$k];
            if ($t === "(") { $depth++; if ($depth === 1) continue; }
            elseif ($t === ")") { $depth--; if ($depth === 0) { $args[] = trim($cur); break; } }
            elseif ($depth === 1 && $t === ",") { $args[] = trim($cur); $cur = ""; continue; }
            if ($depth >= 1) {
                $cur .= is_array($t) ? $t[1] : $t;
            }
        }

        $unquote = static function (?string $s): ?string {
            if ($s === null || strlen($s) < 2) return null;
            $q = $s[0];
            if (($q !== "\x27" && $q !== "\"") || $s[strlen($s) - 1] !== $q) return null;
            $inner = substr($s, 1, -1);
            return $q === "\x27" ? str_replace(["\\\\", "\\\x27"], ["\\", "\x27"], $inner) : stripcslashes($inner);
        };

        $line = $tokens[$i][2];
        if (in_array($fn, $simple_fns, true) && count($args) >= 2) {
            $msg = $unquote($args[0]); $dom = $unquote($args[1]);
            if ($msg !== null && $dom === $domain) {
                $key = "\0" . $msg;
                $entries[$key]["msgid"] = $msg;
                $entries[$key]["refs"][] = "{$rel}:{$line}";
            }
        } elseif (in_array($fn, $ctx_fns, true) && count($args) >= 3) {
            $msg = $unquote($args[0]); $ctx = $unquote($args[1]); $dom = $unquote($args[2]);
            if ($msg !== null && $ctx !== null && $dom === $domain) {
                $key = $ctx . "\x04" . $msg;
                $entries[$key]["msgctxt"] = $ctx;
                $entries[$key]["msgid"]   = $msg;
                $entries[$key]["refs"][]  = "{$rel}:{$line}";
            }
        } elseif (in_array($fn, $plural_fns, true) && count($args) >= 4) {
            $s = $unquote($args[0]); $p = $unquote($args[1]); $dom = $unquote($args[3]);
            if ($s !== null && $p !== null && $dom === $domain) {
                $key = "\0" . $s . "\0" . $p;
                $entries[$key]["msgid"]        = $s;
                $entries[$key]["msgid_plural"] = $p;
                $entries[$key]["refs"][]       = "{$rel}:{$line}";
            }
        }
    }
}

$escape = static fn(string $s): string => str_replace(["\\", "\"", "\n", "\r", "\t"], ["\\\\", "\\\"", "\\n", "\\r", "\\t"], $s);

// Sort deterministically so identical source trees always produce identical catalogs.
ksort($entries, SORT_STRING);
foreach ($entries as &$entry) {
    $entry["refs"] = array_values(array_unique($entry["refs"]));
    sort($entry["refs"], SORT_STRING);
}
unset($entry);

$build_blocks = static function (array $items) use ($escape): array {
    $blocks = [];
    foreach ($items as $e) {
        $block = "";
        foreach ($e["refs"] as $ref) {
            $block .= "#: {$ref}\n";
        }
        if (!empty($e["msgctxt"])) {
            $block .= "msgctxt \"" . $escape($e["msgctxt"]) . "\"\n";
        }
        $block .= "msgid \"" . $escape($e["msgid"]) . "\"\n";
        if (!empty($e["msgid_plural"])) {
            $block .= "msgid_plural \"" . $escape($e["msgid_plural"]) . "\"\n";
            $block .= "msgstr[0] \"\"\nmsgstr[1] \"\"\n";
        } else {
            $block .= "msgstr \"\"\n";
        }
        $blocks[] = trim($block);
    }
    sort($blocks, SORT_STRING);
    return $blocks;
};

// Preserve existing .pot byte-for-byte (including POT-Creation-Date) whenever the catalog strings
// and source references are unchanged, preventing spurious file-hash drift against WordPress.org.
if (is_file($out)) {
    $existing_raw = (string) file_get_contents($out);
    $parts        = preg_split("/\r?\n\r?\n/", trim($existing_raw));
    if (is_array($parts) && count($parts) >= 2) {
        $existing_blocks = array_slice($parts, 1);
        $existing_blocks = array_values(array_filter(array_map(static function (string $b): string {
            $lines = preg_split("/\r?\n/", trim($b));
            if (!is_array($lines)) return trim($b);
            $refs = [];
            $rest = [];
            foreach ($lines as $ln) {
                if (str_starts_with($ln, "#: ")) {
                    $refs[] = $ln;
                } else {
                    $rest[] = $ln;
                }
            }
            sort($refs, SORT_STRING);
            return implode("\n", array_merge($refs, $rest));
        }, $existing_blocks), static fn(string $b): bool => $b !== ""));
        sort($existing_blocks, SORT_STRING);

        if ($existing_blocks === $build_blocks($entries)) {
            echo "Unchanged {$out} (" . count($entries) . " strings; preserved existing POT-Creation-Date)\n";
            exit(0);
        }
    }
}

$date = gmdate("Y-m-d H:i+0000");
$pot  = "# Copyright (C) " . gmdate("Y") . "\n";
$pot .= "# This file is distributed under the GPL-2.0-or-later.\n";
$pot .= "msgid \"\"\nmsgstr \"\"\n";
$pot .= "\"Project-Id-Version: {$domain}\\n\"\n";
$pot .= "\"POT-Creation-Date: {$date}\\n\"\n";
$pot .= "\"MIME-Version: 1.0\\n\"\n";
$pot .= "\"Content-Type: text/plain; charset=UTF-8\\n\"\n";
$pot .= "\"Content-Transfer-Encoding: 8bit\\n\"\n";
$pot .= "\"X-Domain: {$domain}\\n\"\n\n";

foreach ($entries as $e) {
    foreach ($e["refs"] as $ref) {
        $pot .= "#: {$ref}\n";
    }
    if (!empty($e["msgctxt"])) {
        $pot .= "msgctxt \"" . $escape($e["msgctxt"]) . "\"\n";
    }
    $pot .= "msgid \"" . $escape($e["msgid"]) . "\"\n";
    if (!empty($e["msgid_plural"])) {
        $pot .= "msgid_plural \"" . $escape($e["msgid_plural"]) . "\"\n";
        $pot .= "msgstr[0] \"\"\nmsgstr[1] \"\"\n\n";
    } else {
        $pot .= "msgstr \"\"\n\n";
    }
}

file_put_contents($out, $pot);
echo "Generated {$out} (" . count($entries) . " strings)\n";
' "$PLUGIN_DIR" "$SLUG" "$OUT_POT"
