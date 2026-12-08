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
echo "This conversation is the planner: plan, decide, review results. Task runs happen elsewhere: start the runner"
echo "(.agentic/scripts/run.sh); the owner watches it in another terminal tab with: .agentic/scripts/run.sh watch"
echo "When this conversation gets long, run /handoff and continue in a new one."
if [ "${AGENTIC_UNATTENDED:-}" = "1" ]; then
  echo "UNATTENDED: the owner is not here. Approval gates are denied; record them under 'Needs me'."
fi

# The newest STATUS.md wins: a milestone's worktree is usually ahead of this checkout.
status="docs/STATUS.md"
while IFS= read -r p; do
  [ -f "$p/docs/STATUS.md" ] && { [ ! -f "$status" ] || [ "$p/docs/STATUS.md" -nt "$status" ]; } && status="$p/docs/STATUS.md"
done < <(git worktree list --porcelain 2>/dev/null | awk '/^worktree /{p=$2} /^branch refs\/heads\/agent\//{print p}')
if [ -f "$status" ]; then
  echo "-- $status --"
  head -n 60 "$status" | cut -c1-400
fi

if [ -f docs/TASKS.md ]; then
  open=$(grep -cE '^- \[[ ~]\] T[0-9]+' docs/TASKS.md || true)
  blocked=$(grep -cE '^- \[!\] T[0-9]+' docs/TASKS.md || true)
  echo "-- docs/TASKS.md: $open open, $blocked blocked --"
  grep -E '^## Milestone:|^- \[[ ~!]\] T[0-9]+' docs/TASKS.md | head -n 12
fi

# One suggested next step, so the owner does not have to remember the order of the skills.
# The newest task list may be in a milestone's worktree, so look at those too.
files="docs/TASKS.md"
while IFS= read -r p; do [ -f "$p/docs/TASKS.md" ] && files="$files $p/docs/TASKS.md"; done < <(git worktree list --porcelain 2>/dev/null | awk '/^worktree /{p=$2} /^branch refs\/heads\/agent\//{print p}')
base=$(jq -r '.base_branch // "main"' "$cfg" 2>/dev/null || echo main)
unmerged=$(git for-each-ref --format='%(refname:short)' 'refs/heads/agent/*' 2>/dev/null | grep -v -- '-attempt$' | while read -r b; do [ "$(git rev-list --count "$base..$b" 2>/dev/null || echo 0)" -gt 0 ] && echo "$b"; done | head -n 1)
tmux has-session -t "agentic-$(basename "$dir" | tr -c 'A-Za-z0-9_\n-' '_')" 2>/dev/null && running=1 || running=0
# shellcheck disable=SC2086
if [ "$(jq -r '.kickoff_done // false' "$cfg" 2>/dev/null)" != "true" ]; then next="/kickoff (project choices are not recorded yet)"
elif [ "$running" = 1 ]; then next="a run is in progress: .agentic/scripts/run.sh status"
elif cat $files 2>/dev/null | grep -qE '^- \[!\] T[0-9]+'; then next="tasks are blocked: read 'Needs me' in docs/STATUS.md, decide, then unblock them and /run"
elif awk '/^## Milestone: .*status: approved/{a=1;next} /^## /{a=0} a && /^- \[[ ~]\] T[0-9]+/{f=1} END{exit !f}' $files 2>/dev/null; then next="/run (an approved milestone has open tasks)"
elif [ -n "$unmerged" ]; then next="review and merge $unmerged, then .agentic/scripts/wt.sh clean"
elif cat $files 2>/dev/null | grep -qE '^- P[0-9]+ \|'; then next="proposals are waiting under 'Proposed' in docs/TASKS.md: approve some (or /requirements to reshape them)"
else next="/requirements <idea> to plan the next milestone (/mockup for a new screen, /handoff before you stop)"
fi
echo "SUGGESTED NEXT STEP for the owner (say this in your first reply): $next"

wts=$(git worktree list 2>/dev/null | grep -c 'agent/' || true)
if [ "${wts:-0}" -gt 0 ]; then
  echo "-- active worktrees (their docs/STATUS.md may be newer than this one) --"
  git worktree list 2>/dev/null | grep 'agent/'
fi
exit 0
