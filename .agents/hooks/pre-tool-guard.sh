#!/usr/bin/env bash
set -euo pipefail

INPUT="$(cat)"
TOOL_NAME="$(printf '%s' "$INPUT" | jq -r '.toolCall.name // ""')"

allow() {
  printf '{"decision":"allow"}\n'
  exit 0
}

deny() {
  local reason="$1"
  jq -n --arg r "$reason" '{"decision":"deny","reason":$r}'
  exit 0
}

force_ask() {
  local reason="$1"
  jq -n --arg r "$reason" '{"decision":"force_ask","reason":$r}'
  exit 0
}

if [ "$TOOL_NAME" = "write_file" ] || [ "$TOOL_NAME" = "edit_file" ]; then
  TARGET_PATH="$(printf '%s' "$INPUT" | jq -r '.toolCall.args.Path // ""')"
  CONTENT="$(printf '%s' "$INPUT" | jq -r '(.toolCall.args.Content // "") + "\n" + (.toolCall.args.Replacement // "")')"
  BASENAME="$(basename "$TARGET_PATH")"

  # Never silently modify wp-config.php or production .env files (allow .env.example)
  if [[ "$BASENAME" == "wp-config.php" ]] || [[ "$BASENAME" == ".env" ]] || [[ "$BASENAME" == ".env.production" ]]; then
    force_ask "Modifying sensitive configuration file (${BASENAME}) requires explicit user confirmation."
  fi

  # Skip secret scan on this guard script itself
  if [[ "$TARGET_PATH" != *"pre-tool-guard.sh"* ]]; then
    # Detect real BYOK AI keys & Payment Gateway secret keys (Gemini, OpenAI, DeepL, Midtrans, Xendit, Stripe)
    if printf '%s' "$CONTENT" | grep -qE 'AIza[0-9A-Za-z_-]{35}|sk-(proj-|live-|test-)?[A-Za-z0-9_-]{32,}|sk_live_[A-Za-z0-9]{20,}|(SB-)?Mid-server-[A-Za-z0-9_-]{16,}|xnd_production_[A-Za-z0-9_-]{20,}|[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}:fx'; then
      deny "Blocked: Detected what looks like a hardcoded API or Payment Gateway secret key in ${TARGET_PATH}. Store secrets strictly in .env or encrypted WP options."
    fi
  fi

  allow
fi

if [ "$TOOL_NAME" = "run_command" ]; then
  CMD="$(printf '%s' "$INPUT" | jq -r '.toolCall.args.CommandLine // ""')"

  if printf '%s' "$CMD" | grep -qiE '(rm\s+-[a-zA-Z]*r[a-zA-Z]*f[a-zA-Z]*\s+(/|~|/Applications)|DROP\s+DATABASE|DROP\s+TABLE\s+wp_users|TRUNCATE\s+TABLE\s+wp_|migrate:fresh\s+.*--env=production)'; then
    force_ask "Potentially destructive command detected. Please confirm before executing."
  fi

  allow
fi

allow
