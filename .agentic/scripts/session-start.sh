#!/usr/bin/env bash
# Session start (Claude Code SessionStart hook). Prints a short context block and puts the
# project's tool folders on PATH. Kept small on purpose: every line here is paid for in
# every session.
set -u
dir="${CLAUDE_PROJECT_DIR:-$PWD}"
cd "$dir" 2>/dev/null || exit 0
cfg=".agentic.json"

# Tool folders (runtimes installed outside the system paths).
if [ -f "$cfg" ] && command -v jq >/dev/null 2>&1; then
  add=""
  while IFS= read -r p; do
    [ -n "$p" ] && [ -d "$p" ] && add="$add$p:"
  done < <(jq -r '.tools_path[]? // empty' "$cfg" 2>/dev/null)
  if [ -n "$add" ] && [ -n "${CLAUDE_ENV_FILE:-}" ]; then
    echo "export PATH=\"$add\$PATH\"" >> "$CLAUDE_ENV_FILE"
  fi
fi

echo "== agentic toolkit =="
if [ -f "$cfg" ] && command -v jq >/dev/null 2>&1; then
  jq -r '"toolkit \(.toolkit.version // "?") | kickoff_done=\(.kickoff_done // false) | layout=\(.layout // "?") | ui_baseline=\(.ui_baseline // false) | tests=\([.tests // {} | to_entries[] | select(.value) | .key] | join(",") | if . == "" then "none" else . end)"' "$cfg" 2>/dev/null
fi
echo "Rules: the project's own instruction files win. Workflow: .agentic/core/workflow.md (read it before the first change)."
echo "All changes go in a worktree (.agentic/scripts/wt.sh new <slug>), never in this checkout."
echo "Task runs are never done in the owner's conversation: start the runner (.agentic/scripts/run.sh)."
if [ "${AGENTIC_UNATTENDED:-}" = "1" ]; then
  echo "UNATTENDED: the owner is not here. Approval gates are denied; record them under 'Needs me'."
fi

if [ -f docs/STATUS.md ]; then
  echo "-- docs/STATUS.md --"
  head -n 60 docs/STATUS.md
fi

if [ -f docs/TASKS.md ]; then
  open=$(grep -cE '^- \[[ ~]\] T[0-9]+' docs/TASKS.md || true)
  blocked=$(grep -cE '^- \[!\] T[0-9]+' docs/TASKS.md || true)
  echo "-- docs/TASKS.md: $open open, $blocked blocked --"
  grep -E '^## Milestone:|^- \[[ ~!]\] T[0-9]+' docs/TASKS.md | head -n 12
fi

wts=$(git worktree list 2>/dev/null | grep -c 'agent/' || true)
if [ "${wts:-0}" -gt 0 ]; then
  echo "-- active worktrees (their docs/STATUS.md may be newer than this one) --"
  git worktree list 2>/dev/null | grep 'agent/'
fi
exit 0
