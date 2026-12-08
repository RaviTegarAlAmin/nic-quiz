#!/usr/bin/env bash
# Worktrees for agent work. All changes happen in one of these, never in the main checkout.
#   wt.sh new <slug>    create or reuse <projects>/.worktrees/<repo>/<slug> on branch agent/<slug>; prints the path
#   wt.sh path <slug>   print the path
#   wt.sh list          list agent worktrees
#   wt.sh clean         remove worktrees whose branch is merged into the base branch and that are clean
#   wt.sh rm <slug>     remove one worktree (refuses if it has uncommitted changes); keeps the branch
set -euo pipefail

common=$(git rev-parse --path-format=absolute --git-common-dir)
main=$(dirname "$common")
repo=$(basename "$main")
root="${AGENTIC_WORKTREES:-$(dirname "$main")/.worktrees}/$repo"
base=$(jq -r '.base_branch // "main"' "$main/.agentic.json" 2>/dev/null || echo main)

slug_ok() { [[ "${1:-}" =~ ^[a-z0-9][a-z0-9._-]*$ ]] || { echo "slug must be lowercase letters, digits, . _ -" >&2; exit 2; }; }
dirty() { [ -n "$(git -C "$1" status --porcelain 2>/dev/null)" ]; }

case "${1:-}" in
  new)
    slug_ok "${2:-}"; path="$root/$2"; br="agent/$2"
    if [ -d "$path" ]; then echo "$path"; exit 0; fi
    mkdir -p "$root"
    git -C "$main" worktree prune
    if git -C "$main" show-ref --verify --quiet "refs/heads/$br"; then
      git -C "$main" worktree add "$path" "$br" >&2
    else
      git -C "$main" worktree add -b "$br" "$path" "$base" >&2
    fi
    echo "$path"
    ;;
  path)
    slug_ok "${2:-}"; echo "$root/$2"
    ;;
  list)
    git -C "$main" worktree list | grep ' \[agent/' || true
    ;;
  rm)
    slug_ok "${2:-}"; path="$root/$2"
    [ -d "$path" ] || { echo "no worktree at $path" >&2; exit 1; }
    if dirty "$path"; then echo "refusing: $path has uncommitted changes" >&2; exit 1; fi
    git -C "$main" worktree remove "$path"
    echo "removed $path (branch agent/$2 kept)"
    ;;
  clean)
    git -C "$main" worktree prune
    git -C "$main" worktree list --porcelain | awk '/^worktree /{p=$2} /^branch refs\/heads\/agent\//{sub("refs/heads/","",$2); print p "\t" $2}' |
    while IFS=$'\t' read -r path br; do
      # merged = no commits ahead of base, and the branch has had commits of its own
      ahead=$(git -C "$main" rev-list --count "$base..$br")
      moves=$(git -C "$main" reflog show "$br" 2>/dev/null | wc -l)
      if [ "$ahead" -eq 0 ] && [ "$moves" -gt 1 ]; then
        if dirty "$path"; then
          echo "kept (uncommitted changes, needs you): $path"
        else
          git -C "$main" worktree remove "$path" && git -C "$main" branch -d "$br" >/dev/null && echo "removed (merged): $path"
        fi
      fi
    done
    ;;
  *)
    sed -n '2,7p' "$0" | sed 's/^# \{0,1\}//'; exit 2
    ;;
esac
