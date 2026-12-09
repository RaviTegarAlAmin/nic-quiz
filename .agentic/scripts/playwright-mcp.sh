#!/usr/bin/env bash
# Playwright MCP server (`playwright` in .mcp.json starts this). For the planner conversation:
# open the project's running dev site, click, read the page, take a screenshot. Headless, a
# fresh browser profile each time. Unattended task sessions do not get it (not in
# enabledMcpjsonServers, not in unattended.allow); they check with html-shot and tests.
#
# Optional in .agentic.json, for a browser installed outside the system paths:
#   "playwright": { "executable": "/path/to/chrome", "env": { "LD_LIBRARY_PATH": "/path/to/libs" },
#                   "args": ["<extra options for @playwright/mcp>"] }
# Without it Playwright uses its own browser (`npx playwright install chromium`, owner's call).
# Chromium does not start its sandbox when the session runs as root; whether to run the browser
# under another user or pass an option for that in "args" is the owner's decision, not the kit's.
set -u
root="$(cd "$(dirname "$0")/../.." && pwd)"
eval "$(python3 - "$root/.agentic.json" <<'EOF'
import json, os, shlex, sys
try:
    cfg = json.load(open(sys.argv[1]))
except Exception:
    cfg = {}
paths = [p for p in cfg.get("tools_path") or [] if os.path.isdir(p)]
if paths:
    print("export PATH=%s:\"$PATH\"" % shlex.quote(os.pathsep.join(paths)))
pw = cfg.get("playwright") or {}
for k, v in (pw.get("env") or {}).items():
    if k.replace("_", "").isalnum():
        print("export %s=%s" % (k, shlex.quote(str(v))))
print("exe=%s" % shlex.quote(str(pw.get("executable") or "")))
print("extra=(%s)" % " ".join(shlex.quote(str(a)) for a in pw.get("args") or []))
EOF
)"
mkdir -p "$root/.agentic/tmp/playwright"
exec npx -y @playwright/mcp@0.0.86 --headless --isolated \
  --output-dir "$root/.agentic/tmp/playwright" ${exe:+--executable-path "$exe"} "${extra[@]}"
