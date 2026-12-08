#!/usr/bin/env bash
# Secret scan of the files git knows about or would add (ignored files are skipped).
#   secret-scan.sh             working files
#   secret-scan.sh --history   also the whole git history (needs gitleaks)
# Uses gitleaks when it is on PATH, otherwise a small built-in pattern list.
# Exit 0 = clean, 1 = findings, 2 = could not run. Secret values are never printed.
set -uo pipefail
top=$(git rev-parse --show-toplevel 2>/dev/null) || { echo "not a git repo" >&2; exit 2; }
cd "$top"
for p in $(jq -r '.tools_path[]? // empty' .agentic.json 2>/dev/null); do [ -d "$p" ] && PATH="$p:$PATH"; done
skip=':!.agentic/manifest.json'   # file hashes, not secrets
history=0; [ "${1:-}" = "--history" ] && history=1
rc=0

if command -v gitleaks >/dev/null 2>&1; then
  tmp=$(mktemp -d); trap 'rm -rf "$tmp"' EXIT
  git ls-files -co --exclude-standard -z -- . "$skip" | tar -c --null -T - --ignore-failed-read 2>/dev/null | tar -x -C "$tmp"
  echo "\$ gitleaks dir (working files, $(git ls-files -co --exclude-standard -- . "$skip" | wc -l) files)"
  (cd "$tmp" && gitleaks dir . --no-banner --no-color -v --redact=100 --exit-code 1 2>&1) || rc=1
  if [ "$history" -eq 1 ]; then
    echo "\$ gitleaks git (history)"
    gitleaks git . --no-banner --no-color -v --redact=100 --exit-code 1 --log-opts="--all -- . $skip" 2>&1 || rc=1
  fi
  exit $rc
fi

echo "gitleaks not found: using the built-in pattern list (weaker)."
[ "$history" -eq 1 ] && echo "NOT RUN: history scan needs gitleaks."
pat='(AKIA[0-9A-Z]{16}|gh[pousr]_[A-Za-z0-9]{36,}|github_pat_[A-Za-z0-9_]{50,}|xox[baprs]-[A-Za-z0-9-]{10,}|sk-[A-Za-z0-9_-]{20,}|AIza[0-9A-Za-z_-]{35}|-----BEGIN [A-Z ]*PRIVATE KEY-----|(password|passwd|secret|api[_-]?key|token)["'"'"']?[[:space:]]*[:=][[:space:]]*["'"'"'][^"'"'"'$<{ ]{12,}["'"'"'])'
hits=$(git ls-files -co --exclude-standard -z -- . "$skip" | xargs -0 grep -InEi -- "$pat" 2>/dev/null | cut -d: -f1,2 | sort -u)
if [ -n "$hits" ]; then
  echo "$hits" | sed 's/$/: possible secret (value hidden)/'
  exit 1
fi
echo "clean"
exit 0
