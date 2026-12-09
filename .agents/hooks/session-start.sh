#!/usr/bin/env bash
set -euo pipefail

# Read stdin payload (consume cleanly)
cat >/dev/null || true

PHP_BIN="/Applications/XAMPP/xamppfiles/bin/php"
if [ ! -x "$PHP_BIN" ]; then
  PHP_BIN="$(command -v php || true)"
fi

PHP_VER="missing"
if [ -n "$PHP_BIN" ]; then
  PHP_VER="$("$PHP_BIN" -r 'echo PHP_VERSION;' 2>/dev/null || echo 'unknown')"
fi

NODE_VER="$(node -v 2>/dev/null || echo 'missing')"
COMPOSER_STATUS="$(command -v composer >/dev/null 2>&1 && echo 'available' || echo 'missing')"
WPCLI_STATUS="$(command -v wp >/dev/null 2>&1 && echo 'available' || echo 'not installed')"

MSG="WP AI Translator + Laravel License Monorepo Ready | PHP: ${PHP_VER} (${PHP_BIN:-none}) | Node: ${NODE_VER} | Composer: ${COMPOSER_STATUS} | WP-CLI: ${WPCLI_STATUS}. Active skills: wp-ai-translator-builder, wp-admin-ui-react, wp-plugin-qa-and-testing, wp-plugin-release-and-monetize, wp-plugin-directory-guidelines, wp-performance, laravel-license-server, arc. Enforce scoped WP/Laravel security & PHP 8.2-8.4+ compatibility."

jq -n --arg msg "$MSG" '{
  injectSteps: [
    {
      systemMessage: {
        systemMessage: $msg
      }
    }
  ]
}'
