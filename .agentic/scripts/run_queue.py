#!/usr/bin/env python3
"""Unattended task runner. Start it from the project's main checkout (see run.sh).

Takes the first approved milestone in docs/TASKS.md that has open tasks, works in that
milestone's worktree, and runs one fresh headless Claude session per task. Each session
follows .agentic/core/orchestrator.md. State is in git, so a crash loses at most one task.

  run_queue.py [--max N] [--task T012] [--milestone slug] [--no-push] [--dry-run]

Stops after N tasks (default unattended.max_tasks, 5), when nothing is runnable, or when
the queue is empty. Then writes "Last unattended run" to docs/STATUS.md, logs usage to
docs/USAGE.csv and pushes agent/<slug>. Never touches the base branch.
"""
import argparse
import csv
import datetime
import json
import os
import re
import subprocess
import sys
from pathlib import Path

TASK_RE = re.compile(r"^- \[(?P<st>[ ~x!])\] (?P<id>T\d+) \| (?P<type>[\w-]+) \| (?P<size>[\w-]+) \| (?P<rest>.*)$")
MS_RE = re.compile(r"^## Milestone: (?P<slug>[a-z0-9][a-z0-9._-]*) \| status: (?P<status>\w+)")
AFTER_RE = re.compile(r"\| after: (T\d+(?:\s*,\s*T\d+)*)")
RESULT_RE = re.compile(r"RESULT: (done|blocked)\b.*?rounds=(\d+)", re.S)

DEFAULT_ALLOW = [
    "Read", "Edit", "Write", "Agent", "Skill",
    "Bash(git *)", "Bash(ls *)", "Bash(cat *)", "Bash(grep *)", "Bash(rg *)", "Bash(find *)",
    "Bash(head *)", "Bash(tail *)", "Bash(wc *)", "Bash(sed *)", "Bash(mkdir *)", "Bash(jq *)",
    "Bash(.agentic/scripts/*)", "Bash(./.agentic/scripts/*)",
    "Bash(python3 .agentic/scripts/*)", "Bash(bash .agentic/scripts/*)", "Bash(html-shot *)",
]
KEEP_LOGS = 30  # session streams kept under <worktrees>/<repo>/logs
USAGE_COLS = ["date", "milestone", "task", "type", "size", "result", "fix_rounds", "minutes", "turns",
              "cost_usd", "input_tokens", "output_tokens", "cache_read_tokens", "cache_write_tokens", "models",
              "orch_peak_ctx", "agents"]


def sh(args, cwd, check=True, env=None):
    r = subprocess.run(args, cwd=cwd, text=True, capture_output=True, env=env)
    if check and r.returncode != 0:
        raise RuntimeError("%s failed: %s" % (" ".join(args), (r.stderr or r.stdout).strip()))
    return r.stdout.strip()


def parse_tasks(path):
    milestones, cur = [], None
    if not path.exists():
        return milestones
    for n, line in enumerate(path.read_text().splitlines()):
        m = MS_RE.match(line)
        if m:
            cur = {"slug": m["slug"], "status": m["status"], "tasks": []}
            milestones.append(cur)
            continue
        if line.startswith("## "):
            cur = None
            continue
        t = TASK_RE.match(line)
        if t and cur is not None:
            d = t.groupdict()
            a = AFTER_RE.search(line)
            d["after"] = re.findall(r"T\d+", a.group(1)) if a else []
            d["line"] = n
            cur["tasks"].append(d)
    return milestones


def runnable(ms, only=None):
    done = {t["id"] for t in ms["tasks"] if t["st"] == "x"}
    for t in ms["tasks"]:
        if only and t["id"] != only:
            continue
        if t["st"] in " ~" and all(a in done for a in t["after"]):
            return t
    return None


def set_state(path, task_id, state, note=None):
    lines = path.read_text().splitlines()
    for i, line in enumerate(lines):
        m = TASK_RE.match(line)
        if m and m["id"] == task_id:
            line = "- [%s]%s" % (state, line[5:])
            if note and "| blocked:" not in line:
                line += " | blocked: " + note
            lines[i] = line
    path.write_text("\n".join(lines) + "\n")


def model_for(task, cfg):
    models = cfg.get("models") or {}
    hard = task["type"] == "feat" or task["size"] == "hard"
    return (models.get("engineer_hard", "opus") if hard else models.get("engineer_default", "sonnet"))


def parse_stream(out):
    """Read the stream-json events of one session. A session that starts agents ends with several
    result events (one per turn that an agent's return triggers): texts and usage are added up,
    cost is the running total. Context per agent is the largest prompt any of its turns sent."""
    results, agents, names = [], {}, {}
    for line in out.splitlines():
        try:
            d = json.loads(line)
        except ValueError:
            continue
        if not isinstance(d, dict):
            continue
        if d.get("type") == "result":
            results.append(d)
        if d.get("type") != "assistant":
            continue
        m = d.get("message") or {}
        u = m.get("usage") or {}
        for b in m.get("content") or []:
            if isinstance(b, dict) and b.get("type") == "tool_use" and b.get("name") in ("Agent", "Task"):
                i = b.get("input") or {}
                names[b.get("id")] = (i.get("subagent_type") or "agent") + (":" + i["model"] if i.get("model") else "")
        a = agents.setdefault(d.get("parent_tool_use_id"), {"peak": 0, "turns": set()})
        ctx = sum(u.get(k) or 0 for k in ("input_tokens", "cache_read_input_tokens", "cache_creation_input_tokens"))
        a["peak"] = max(a["peak"], ctx)
        a["turns"].add(m.get("id"))
    if not results:
        return {}
    data = dict(results[-1])
    data["result"] = "\n".join(str(r.get("result") or "") for r in results).strip()
    data["num_turns"] = sum(r.get("num_turns") or 0 for r in results)
    data["is_error"] = any(r.get("is_error") for r in results)
    data["total_cost_usd"] = max(r.get("total_cost_usd") or 0 for r in results)
    data["usage"] = {k: sum((r.get("usage") or {}).get(k) or 0 for r in results)
                     for k in ("input_tokens", "output_tokens", "cache_read_input_tokens", "cache_creation_input_tokens")}
    data["orch_peak_ctx"] = (agents.get(None) or {}).get("peak", "")
    data["agents"] = "; ".join("%s peak=%dk turns=%d" % (names.get(k, "agent"), round(v["peak"] / 1000), len(v["turns"]))
                               for k, v in agents.items() if k is not None)
    return data


def claude(prompt, wt, cfg, env, timeout_min, log=None):
    """One headless session. `log`: file that gets the session's raw event stream (outside git),
    so a session that went wrong can be read afterwards."""
    un = cfg.get("unattended") or {}
    cmd = [os.environ.get("AGENTIC_CLAUDE_BIN", "claude"), "-p", prompt,
           "--model", un.get("orchestrator_model", "sonnet"),
           "--effort", un.get("orchestrator_effort", "medium"),
           "--output-format", "stream-json", "--verbose", "--permission-mode", "acceptEdits",
           "--allowedTools", *(DEFAULT_ALLOW + ["Bash(%s/.agentic/scripts/*)" % wt] + list(un.get("allow") or []))]
    if un.get("max_usd_per_task"):
        cmd += ["--max-budget-usd", str(un["max_usd_per_task"])]
    t0 = datetime.datetime.now()
    try:
        r = subprocess.run(cmd, cwd=wt, text=True, capture_output=True, env=env, timeout=timeout_min * 60,
                           stdin=subprocess.DEVNULL)
        out, err = r.stdout, "exit %s %s" % (r.returncode, r.stderr[-300:])
    except subprocess.TimeoutExpired as e:
        out = e.stdout.decode() if isinstance(e.stdout, bytes) else (e.stdout or "")
        err = "runner: timed out after %d min" % timeout_min
    if log:
        log.parent.mkdir(parents=True, exist_ok=True)
        with log.open("a") as f:
            f.write(out + ("" if out.endswith("\n") else "\n") + json.dumps({"type": "runner", "note": err}) + "\n")
        for old in sorted(log.parent.glob("*.jsonl"), key=lambda q: q.stat().st_mtime)[:-KEEP_LOGS]:
            old.unlink()
    data = parse_stream(out)
    data["timed_out"] = err.startswith("runner: timed out")
    if "result" not in data or err.startswith("runner:"):
        data.update(is_error=True, result=(data.get("result", "") + " " + (err if err.startswith("runner:")
                                           else "runner: no result event (%s)" % err)).strip())
    # wall-clock time: the session's own duration_ms leaves out the time its agents took
    data["wall_minutes"] = round((datetime.datetime.now() - t0).total_seconds() / 60, 1)
    return data, out


def add_usage(a, b):
    """Usage of two sessions on the same task, as one."""
    d = dict(b)
    d["result"] = (str(a.get("result") or "") + "\n" + str(b.get("result") or "")).strip()
    for k in ("num_turns", "total_cost_usd", "wall_minutes"):
        d[k] = round((a.get(k) or 0) + (b.get(k) or 0), 4)
    d["usage"] = {k: ((a.get("usage") or {}).get(k) or 0) + ((b.get("usage") or {}).get(k) or 0)
                  for k in set(a.get("usage") or {}) | set(b.get("usage") or {})}
    mu = {k: dict(v or {}) for k, v in (a.get("modelUsage") or {}).items()}
    for k, v in (b.get("modelUsage") or {}).items():
        mu.setdefault(k, {})["costUSD"] = (mu.get(k, {}).get("costUSD") or 0) + ((v or {}).get("costUSD") or 0)
    d["modelUsage"] = mu
    d["orch_peak_ctx"] = max(a.get("orch_peak_ctx") or 0, b.get("orch_peak_ctx") or 0) or ""
    d["agents"] = "; ".join(x for x in (a.get("agents"), b.get("agents")) if x)
    return d


def task_state(tasks_path, slug, task_id):
    for m in parse_tasks(tasks_path):
        for x in m["tasks"]:
            if m["slug"] == slug and x["id"] == task_id:
                return x
    # A session rewrote the line out of format (seen: the blocked note put before the type).
    # Read the state mark alone, so the run goes on instead of crashing.
    m = re.search(r"^- \[([ ~x!])\] %s\b(.*)$" % re.escape(task_id), tasks_path.read_text(), re.M)
    return {"id": task_id, "st": m.group(1) if m else " ", "rest": m.group(2) if m else "", "after": []}


def usage_row(ms, task, result, rounds, data):
    u = data.get("usage") or {}
    return {
        "date": datetime.datetime.now().strftime("%Y-%m-%d %H:%M"), "milestone": ms, "task": task.get("id", ""),
        "type": task.get("type", ""), "size": task.get("size", ""), "result": result, "fix_rounds": rounds,
        "minutes": data.get("wall_minutes", round((data.get("duration_ms") or 0) / 60000, 1)), "turns": data.get("num_turns", ""),
        "cost_usd": round(data.get("total_cost_usd") or 0, 4),
        "input_tokens": u.get("input_tokens", ""), "output_tokens": u.get("output_tokens", ""),
        "cache_read_tokens": u.get("cache_read_input_tokens", ""),
        "cache_write_tokens": u.get("cache_creation_input_tokens", ""),
        "models": " ".join("%s=$%.4f" % (k, (v or {}).get("costUSD") or 0)
                           for k, v in sorted((data.get("modelUsage") or {}).items())),
        "orch_peak_ctx": data.get("orch_peak_ctx", ""), "agents": data.get("agents", ""),
    }


def log_usage(wt, row):
    path = wt / "docs" / "USAGE.csv"
    new = not path.exists()
    path.parent.mkdir(exist_ok=True)
    if not new:  # a log written by an older runner has fewer columns: bring its header up to date
        with path.open(newline="") as f:
            reader = csv.DictReader(f)
            old, header = list(reader), reader.fieldnames
        if header != USAGE_COLS:
            with path.open("w", newline="") as f:
                w = csv.DictWriter(f, fieldnames=USAGE_COLS, extrasaction="ignore")
                w.writeheader()
                w.writerows(old)
    with path.open("a", newline="") as f:
        w = csv.DictWriter(f, fieldnames=USAGE_COLS)
        if new:
            w.writeheader()
        w.writerow(row)


def commit_all(wt, msg):
    sh(["git", "add", "-A"], wt)
    if sh(["git", "status", "--porcelain"], wt):
        sh(["git", "commit", "-q", "-m", msg], wt)


def write_last_run(wt, text):
    path = wt / "docs" / "STATUS.md"
    body = path.read_text() if path.exists() else "# Status\n"
    body = re.sub(r"\n## Last unattended run\n.*?(?=\n## |\Z)", "", body, flags=re.S).rstrip("\n")
    path.write_text(body + "\n\n## Last unattended run\n" + text.rstrip("\n") + "\n")


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("--max", type=int)
    ap.add_argument("--task")
    ap.add_argument("--milestone")
    ap.add_argument("--no-push", action="store_true")
    ap.add_argument("--dry-run", action="store_true", help="show what would run, start nothing")
    a = ap.parse_args()

    common = Path(sh(["git", "rev-parse", "--path-format=absolute", "--git-common-dir"], "."))
    main_co = common.parent
    if Path(sh(["git", "rev-parse", "--show-toplevel"], ".")) != main_co:
        sys.exit("Start the runner from the main checkout: %s" % main_co)
    cfg = json.loads((main_co / ".agentic.json").read_text())
    un = cfg.get("unattended") or {}
    max_tasks = a.max or un.get("max_tasks", 5)
    scripts = main_co / ".agentic" / "scripts"

    env = dict(os.environ, AGENTIC_UNATTENDED="1")
    for k in ("CLAUDECODE", "CLAUDE_CODE_ENTRYPOINT"):
        env.pop(k, None)
    # `claude -p` stops waiting for a background agent after 10 idle minutes and drops its result
    # (Claude Code docs, headless: "Background tasks at exit"). The task time limit below is the cap.
    env.setdefault("CLAUDE_CODE_PRINT_BG_WAIT_CEILING_MS", "0")
    extra = [p for p in cfg.get("tools_path") or [] if os.path.isdir(p)]
    env["PATH"] = os.pathsep.join(extra + [env.get("PATH", "")])

    if not a.dry_run:
        print(sh([str(scripts / "wt.sh"), "clean"], main_co) or "worktrees: nothing to clean")

    # Pick the milestone: first approved one with a runnable task. A milestone's own worktree,
    # if it exists, holds the newest docs/TASKS.md.
    root = Path(os.environ.get("AGENTIC_WORKTREES", main_co.parent / ".worktrees")) / main_co.name
    chosen = None
    for ms in parse_tasks(main_co / "docs" / "TASKS.md"):
        if ms["status"] != "approved" or (a.milestone and ms["slug"] != a.milestone):
            continue
        wt_tasks = root / ms["slug"] / "docs" / "TASKS.md"
        if wt_tasks.exists():
            ms = next((m for m in parse_tasks(wt_tasks) if m["slug"] == ms["slug"]), ms)
        if runnable(ms, a.task):
            chosen = ms
            break
    if not chosen:
        print("Nothing to run: no approved milestone with a runnable task in docs/TASKS.md.")
        return 0
    slug = chosen["slug"]
    if a.dry_run:
        t = runnable(chosen, a.task)
        print("Would run milestone %s, up to %d task(s), starting with %s (%s, %s -> engineer model %s)."
              % (slug, max_tasks, t["id"], t["type"], t["size"], model_for(t, cfg)))
        return 0

    fresh = not (root / slug).exists()
    wt = Path(sh([str(scripts / "wt.sh"), "new", slug], main_co).splitlines()[-1])
    if not (wt / ".agentic" / "core" / "orchestrator.md").exists():
        sys.exit("The toolkit files are not committed on the base branch yet; commit them first.")
    install = (cfg.get("commands") or {}).get("install")
    if fresh and install:
        print("install: %s" % install)
        r = subprocess.run(install, shell=True, cwd=wt, env=env, text=True, capture_output=True)
        print("install exit %s%s" % (r.returncode, "" if r.returncode == 0 else ": " + r.stderr[-400:]))

    tasks_path = wt / "docs" / "TASKS.md"
    timeout_min = un.get("task_timeout_min", 45)
    summary, total = [], 0.0
    for _ in range(max_tasks):
        ms = next(m for m in parse_tasks(tasks_path) if m["slug"] == slug)
        t = runnable(ms, a.task)
        if not t:
            break
        start = sh(["git", "rev-parse", "HEAD"], wt)
        set_state(tasks_path, t["id"], "~")
        print("== %s (%s, %s) engineer model: %s" % (t["id"], t["type"], t["size"], model_for(t, cfg)), flush=True)
        prompt = ("Unattended run; the owner is not here. Read .agentic/core/orchestrator.md and follow it exactly "
                  "for task %s of milestone %s. Engineer model for this task: %s. Do only this task."
                  % (t["id"], slug, model_for(t, cfg)))
        log = root / "logs" / ("%s-%s-%s.jsonl" % (datetime.datetime.now().strftime("%Y%m%d-%H%M"), slug, t["id"]))
        data, _raw = claude(prompt, wt, cfg, env, timeout_min, log)
        after = task_state(tasks_path, slug, t["id"])
        if after["st"] not in "x!" and not data.get("timed_out"):
            # The session ended by itself with the task still open (seen when it stops waiting for
            # an agent). One more session, once, continues from what is in the worktree.
            print("   %s: session ended with the task open; one continuation" % t["id"], flush=True)
            tail = str(data.get("result") or "")[-300:].replace("\n", " ")
            again = ("Unattended run; the owner is not here. An earlier session on task %s of milestone %s ended "
                     "before the task was closed. Its last words: \"%s\". Whatever it built is in this worktree, "
                     "committed or not (git status, git diff, git log). Do not start over and do not discard it. "
                     "Read .agentic/core/orchestrator.md and carry the task on from where it stands: if the build is "
                     "not finished, a fresh engineer finishes it from the diff; then verify, review, fix and close "
                     "as the procedure says. Engineer model for this task: %s. Do only this task. This is the only "
                     "continuation: if you cannot close the task, block it with the reason."
                     % (t["id"], slug, tail, model_for(t, cfg)))
            data = add_usage(data, claude(again, wt, cfg, env, timeout_min, log)[0])
            after = task_state(tasks_path, slug, t["id"])
        text = str(data.get("result") or "")
        m = RESULT_RE.search(text)
        rounds = m.group(2) if m else ""
        if after["st"] == "x":
            result = "done"
        elif after["st"] == "!":
            result = "blocked"
            if sh(["git", "status", "--porcelain"], wt):
                # blocked with work left uncommitted: keep it on the side branch, not on the milestone branch
                sh(["git", "add", "-A"], wt)
                sh(["git", "commit", "-q", "-m", "wip(%s): attempt left uncommitted by a blocked task" % t["id"]], wt)
                sh(["git", "branch", "-f", "agent/%s--%s-attempt" % (slug, t["id"])], wt)
                sh(["git", "reset", "-q", "--hard", "HEAD~1"], wt)
        else:
            # The session ended without closing the task. Keep its work on a side branch, put the
            # milestone branch back where it was, and block the task so the run can go on cleanly.
            result = "blocked"
            sh(["git", "add", "-A"], wt)
            if sh(["git", "status", "--porcelain"], wt) or sh(["git", "rev-parse", "HEAD"], wt) != start:
                if sh(["git", "status", "--porcelain"], wt):
                    sh(["git", "commit", "-q", "-m", "wip(%s): unfinished attempt" % t["id"]], wt)
                sh(["git", "branch", "-f", "agent/%s--%s-attempt" % (slug, t["id"])], wt)
                sh(["git", "reset", "-q", "--hard", start], wt)
            set_state(tasks_path, t["id"], "!", "session ended without closing the task (log: %s): " % log.name + text[-120:].replace("\n", " ").replace("|", "/"))
        row = usage_row(slug, t, result, rounds, data)
        log_usage(wt, row)
        commit_all(wt, "chore(agentic): %s %s, usage logged" % (t["id"], result))
        total += row["cost_usd"]
        summary.append("- %s %s: %s (%s min, $%s)" % (t["id"], t["type"], result, row["minutes"], row["cost_usd"]))
        print(summary[-1], flush=True)
        if a.task:
            break
        if result == "blocked" and "environment:" in (text + after["rest"]).lower():
            # something outside the repo is not reachable: the next task would fail the same way
            print("Stopping the run: %s is blocked by the environment." % t["id"], flush=True)
            break

    ms = next(m for m in parse_tasks(tasks_path) if m["slug"] == slug)
    left = [t for t in ms["tasks"] if t["st"] in " ~"]
    blocked = [t for t in ms["tasks"] if t["st"] == "!"]
    if summary and not left and not blocked:
        print("== milestone close: review of the whole branch and next-batch proposal", flush=True)
        data, _raw = claude("Unattended run; the owner is not here. Read .agentic/core/orchestrator.md and follow its "
                            "section 'Milestone close' for milestone %s." % slug, wt, cfg, env, timeout_min,
                            root / "logs" / ("%s-%s-close.jsonl" % (datetime.datetime.now().strftime("%Y%m%d-%H%M"), slug)))
        row = usage_row(slug, {"id": "close", "type": "review", "size": ""},
                        "error" if data.get("is_error") else "done", "", data)
        log_usage(wt, row)
        total += row["cost_usd"]
        summary.append("- milestone close: %s ($%s)" % (row["result"], row["cost_usd"]))

    if summary:
        branch = "agent/" + slug
        text = "%s, branch `%s`\n%s\n- total: $%.2f\n- left in this milestone: %d open, %d blocked\n" % (
            datetime.datetime.now().strftime("%Y-%m-%d %H:%M"), branch, "\n".join(summary), total, len(left), len(blocked))
        if blocked:
            text += "- blocked: %s (see docs/TASKS.md and 'Needs me' above)\n" % ", ".join(t["id"] for t in blocked)
        write_last_run(wt, text)
        commit_all(wt, "docs(agentic): status after unattended run")
        if not a.no_push and sh(["git", "remote"], wt, check=False):
            r = subprocess.run(["git", "push", "-q", "-u", "origin", branch], cwd=wt, text=True, capture_output=True)
            print("push %s: %s" % (branch, "ok" if r.returncode == 0 else "FAILED " + r.stderr.strip()[-200:]))
        print("\nLast unattended run\n" + text)
        print("Worktree: %s" % wt)
    else:
        print("Nothing was runnable in milestone %s (open tasks wait on blocked ones)." % slug)
    return 0


if __name__ == "__main__":
    sys.exit(main())
