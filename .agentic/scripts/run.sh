#!/usr/bin/env bash
# Start the task runner detached in tmux, so task runs never happen in the owner's conversation.
# Arguments are passed to run_queue.py (e.g. --max 3, --task T012, --no-push, --dry-run).
#   run.sh [args]     start
#   run.sh status     is it running, and the last lines of its log
#   run.sh watch      follow the log (for a second terminal tab)
set -euo pipefail
common=$(git rev-parse --path-format=absolute --git-common-dir)
main=$(dirname "$common"); repo=$(basename "$main")
dir="${AGENTIC_WORKTREES:-$(dirname "$main")/.worktrees}/$repo"
log="$dir/run.log"; session="agentic-${repo//[^A-Za-z0-9_-]/_}"
mkdir -p "$dir"

if [ "${1:-}" = "status" ]; then
  if tmux has-session -t "$session" 2>/dev/null; then echo "running (tmux attach -t $session)"; else echo "not running"; fi
  [ -f "$log" ] && tail -n 20 "$log"
  exit 0
fi
if [ "${1:-}" = "watch" ]; then
  # For a second terminal tab: follow the log. Ctrl-C stops watching, never the run.
  touch "$log"; exec tail -n 40 -F "$log"
fi
if [[ " $* " == *" --dry-run "* ]]; then
  cd "$main" && exec python3 .agentic/scripts/run_queue.py "$@"
fi
if tmux has-session -t "$session" 2>/dev/null; then
  echo "already running: tmux attach -t $session" >&2; exit 1
fi
args=""; [ $# -gt 0 ] && args=$(printf '%q ' "$@")   # printf with no arguments would pass an empty one
tmux new-session -d -s "$session" -c "$main" \
  "env -u CLAUDECODE -u CLAUDE_CODE_ENTRYPOINT python3 .agentic/scripts/run_queue.py $args 2>&1 | tee -a $(printf '%q' "$log")"
echo "started in tmux session $session"
echo "watch:  .agentic/scripts/run.sh watch   (in another terminal tab)      log: $log"
echo "status: .agentic/scripts/run.sh status"
