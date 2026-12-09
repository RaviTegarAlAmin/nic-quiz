#!/usr/bin/env python3
"""Approval gate (Claude Code PreToolUse hook).

Reads the hook JSON on stdin. If the tool call hits an approval gate it answers
"ask" (owner present) or "deny" (AGENTIC_UNATTENDED=1). Otherwise prints nothing.

This is a pattern check, not a sandbox: it catches the plain cases and makes the
rule visible. The rules themselves are in .agentic/core/workflow.md section 6.
"""
import json
import os
import re
import sys

SECRET_FILE = re.compile(
    r"""(^|[\s/'"=])(
        \.env(?!\.(example|sample|template|dist)\b)(\.[\w.-]+)?   # .env, .env.production
      | \.dev\.vars(?!\.example)
      | [\w.-]*\.pem | [\w.-]*\.p12 | [\w.-]*\.pfx
      | id_(rsa|ed25519|ecdsa)[\w.-]*
      | auth\.json | \.npmrc | \.netrc
      | credentials[\w.-]*\.json | service[-_]account[\w.-]*\.json
    )($|[\s'";|&)])""",
    re.X,
)

BASH_GATES = [
    ("force push", r"\bgit\b[^|;&]*\bpush\b[^|;&]*(--force\b|--force-with-lease\b|\s-[a-zA-Z]*f\b|\s\+[\w/.-]+)"),
    ("deleting a remote branch", r"\bgit\b[^|;&]*\bpush\b[^|;&]*(--delete\b|\s-d\b|\s:[\w/.-]+)"),
    ("deploy or publish", r"\b(wrangler\s+(pages\s+)?(deploy|publish)|wrangler\s+versions\s+deploy|npm\s+(run\s+)?deploy\b|"
                          r"(npm|pnpm|yarn)\s+publish\b|vercel(\s+deploy|\s+--prod)|netlify\s+deploy|firebase\s+deploy|"
                          r"clasp\s+(push|deploy)|fly\s+deploy|docker\s+push|kubectl\s+apply|terraform\s+(apply|destroy)|"
                          r"gh\s+release\s+create|envoy\s+run|dep\s+deploy)\b"),
    ("secret store", r"\b(wrangler\s+secret|gh\s+secret|vault\s+(kv|write|read)|aws\s+secretsmanager|doppler\s+secrets)\b"),
    ("public repo", r"\bgh\s+repo\s+(create\b|edit\b[^|;&]*--visibility\s+public)"),
    ("deleting data", r"(\b(drop|truncate)\s+(table|database|schema)\b|\bmigrate:(fresh|reset|refresh)\b|\bdb:wipe\b|"
                      r"\bdropdb\b|\bFLUSHALL\b|\bFLUSHDB\b|"
                      r"\brm\s+-[a-zA-Z]*r[a-zA-Z]*\s+[^|;&]*(\bstorage\b|\bdatabase\b|\bdata\b|\.git\b|\s/\s|\s~))"),
]

UNATTENDED_ONLY = [
    ("pushing (the runner pushes the branch itself)", r"\bgit\b[^|;&]*\bpush\b"),
    ("merging or switching to the base branch", r"\bgit\b[^|;&]*\b(merge|rebase)\b"),
]

# Only paths under these top-level folders are judged, so that things like '/api/users' in a
# grep pattern are not mistaken for files. System binaries (/usr, /bin) are left alone.
ABS_PATH = re.compile(r"""(?:^|(?<=[\s'"=(<>]))(~(?=/|\s|$)|\$HOME\b|\$\{HOME\}|"""
                      r"""/(?:root|srv|etc|var|home|opt|mnt|media|boot|run)(?:/[\w.@+-]*)*)""")
ALWAYS_OK_PREFIXES = ("/tmp", "/dev/null", "/dev/stdin", "/dev/stdout", "/dev/stderr", "/proc/self")


def commit_text_removed(cmd):
    """A commit message may name a secrets file ("no .env needed") without touching it. In a
    command that is only git add / git commit, drop the quoted text and here-documents before
    the file-name check; any other command is checked whole."""
    bare = re.sub(r"<<-?\s*(['\"]?)(\w+)\1.*?^\s*\2\s*$", " ", cmd, flags=re.S | re.M)
    bare = re.sub(r"'[^']*'|\"(?:[^\"\\]|\\.)*\"", " ", bare)
    parts = [x.strip() for x in re.split(r"&&|\|\||;|\n", re.sub(r"\$\(\s*cat\s*\)", " ", bare)) if x.strip()]
    if parts and all(re.match(r"git\s+(-C\s+\S+\s+)?(add|commit|status|diff|log|rev-parse)\b", x) or x == ")" for x in parts) \
            and any(re.match(r"git\s+(-C\s+\S+\s+)?commit\b", x) for x in parts):
        return bare
    return cmd


def load_config(project_dir):
    try:
        with open(os.path.join(project_dir, ".agentic.json")) as f:
            return json.load(f)
    except (OSError, ValueError):
        return {}


def outside(path, roots):
    if path.startswith(("~", "$HOME", "${HOME}")):
        return True
    path = os.path.normpath(path)
    if any(path == p or path.startswith(p + "/") for p in ALWAYS_OK_PREFIXES):
        return False
    return not any(path == r or path.startswith(r.rstrip("/") + "/") for r in roots)


def check(data, cfg):
    tool = data.get("tool_name", "")
    ti = data.get("tool_input") or {}
    roots = [cfg.get("workspace_root") or "/home/reidgear"]
    unattended = os.environ.get("AGENTIC_UNATTENDED") == "1"

    if tool == "Bash":
        cmd = ti.get("command", "")
        dry = re.search(r"--dry-run\b|\bdeploy:dry\b", cmd)
        for name, pat in BASH_GATES:
            if re.search(pat, cmd, re.I) and not (dry and name == "deploy or publish"):
                return name
        for pat in (cfg.get("gates") or {}).get("extra_patterns") or []:
            try:
                if re.search(pat, cmd, re.I):
                    return "project gate /%s/" % pat
            except re.error:
                continue
        if SECRET_FILE.search(commit_text_removed(cmd)):
            return "touching a secrets file"
        if unattended:
            for name, pat in UNATTENDED_ONLY:
                if re.search(pat, cmd):
                    return name
        for m in ABS_PATH.finditer(cmd):
            if outside(m.group(1), roots):
                return "path outside the workspace (%s)" % m.group(1)
        return None

    path = ti.get("file_path") or ti.get("notebook_path") or ""
    if path:
        if SECRET_FILE.search(" " + path):
            return "touching a secrets file"
        skills = os.path.expanduser("~/.claude/skills")  # the owner's own installed skills may be read
        if tool == "Read" and os.path.normpath(path).startswith(skills + "/"):
            return None
        if os.path.isabs(path) and outside(path, roots):
            return "path outside the workspace (%s)" % path
    return None


def main():
    try:
        data = json.load(sys.stdin)
    except ValueError:
        return 0
    project_dir = os.environ.get("CLAUDE_PROJECT_DIR") or data.get("cwd") or os.getcwd()
    reason = check(data, load_config(project_dir))
    if not reason:
        return 0
    if os.environ.get("AGENTIC_UNATTENDED") == "1":
        decision = "deny"
        text = ("Approval gate: %s. The owner is not here, so this is not allowed. If the task needs this action: "
                "do not work around it, record it under 'Needs me' in docs/STATUS.md, block the task, and continue. "
                "If your command only named it inside text it was writing (a note, a status line, a commit "
                "message): write that text with the Edit tool instead and go on; that is not a workaround." % reason)
    else:
        decision = "ask"
        text = "Approval gate: %s. The owner must approve this." % reason
    print(json.dumps({"hookSpecificOutput": {
        "hookEventName": "PreToolUse",
        "permissionDecision": decision,
        "permissionDecisionReason": text,
    }}))
    return 0


if __name__ == "__main__":
    sys.exit(main())
