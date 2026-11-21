#!/usr/bin/env bash
set -euo pipefail

INPUT="$(cat)"
TARGET_PATH="$(printf '%s' "$INPUT" | jq -r '.toolCall.args.Path // ""')"
CWD="$(printf '%s' "$INPUT" | jq -r '.cwd // ""')"

# Whenever ROADMAP-A-TO-Z.md is updated, regenerate roadmap.html automatically!
if [[ "$TARGET_PATH" == *"ROADMAP-A-TO-Z.md" ]] && [ -n "$CWD" ]; then
  SYNC_SCRIPT="${CWD}/.agents/scripts/sync-roadmap-html.py"
  if [ -f "$SYNC_SCRIPT" ]; then
    python3 "$SYNC_SCRIPT" "${CWD}/.agents/ROADMAP-A-TO-Z.md" "${CWD}/roadmap.html" >/dev/null 2>&1 || true
  fi
fi

# PostToolUse strictly expects an empty JSON object
printf '{}\n'
