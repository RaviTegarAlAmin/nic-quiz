#!/usr/bin/env python3
"""Drive FigCraft on the owner's PC from the command line (its MCP server over ssh).

  figcraft.py tools                          list the tools
  figcraft.py guide                          the server's own instructions (read once)
  figcraft.py commands [filter]              list commands with their parameters
  figcraft.py call <tool> [json | @file]     call a tool, print its text result
  figcraft.py cmd <command> [json | @file]   run one command (run_command)
  figcraft.py batch @file [label]            run a list of commands as one undo step
  figcraft.py shot <out.png> [ids] [maxSize] save a screenshot (page, or comma-separated layer ids)

  --mode window|headless   default from mockup.tool in .agentic.json (window: the open FigCraft window)

It only answers while the owner is logged in on the PC. On "connection" errors: say so and
stop, do not debug the connection. Exit 0 ok, 1 tool error, 2 could not connect.
"""
import base64
import json
import os
import queue
import subprocess
import sys
import threading
import time

TIMEOUT = 90


def config():
    try:
        top = subprocess.run(["git", "rev-parse", "--show-toplevel"], capture_output=True, text=True).stdout.strip()
        return (json.load(open(os.path.join(top, ".agentic.json"))).get("mockup") or {})
    except (OSError, ValueError):
        return {}


class Unreachable(Exception):
    pass


def connect(mode, host, tries=4):
    """The link (ssh through Tailscale) sometimes times out while connecting; try a few times."""
    for n in range(tries):
        try:
            return Client(mode, host)
        except Unreachable as e:
            last = str(e)
            time.sleep(2)
    print("FigCraft not reachable after %d tries (%s). The PC may be off or logged out." % (tries, last), file=sys.stderr)
    sys.exit(2)


class Client:
    def __init__(self, mode, host):
        self.p = subprocess.Popen(["ssh", "-T", "-o", "BatchMode=yes", "-o", "ConnectTimeout=25", host, mode],
                                  stdin=subprocess.PIPE, stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True, bufsize=1)
        self.q, self.err, self.n = queue.Queue(), [], 0
        threading.Thread(target=self._read, daemon=True).start()
        threading.Thread(target=lambda: [self.err.append(x) for x in self.p.stderr], daemon=True).start()
        r = self.request("initialize", {"protocolVersion": "2025-06-18", "capabilities": {},
                                        "clientInfo": {"name": "agentic-figcraft", "version": "0"}})
        self.info = r
        self.p.stdin.write(json.dumps({"jsonrpc": "2.0", "method": "notifications/initialized"}) + "\n")
        self.p.stdin.flush()

    def _read(self):
        for line in self.p.stdout:
            self.q.put(line)
        self.q.put(None)

    def request(self, method, params):
        self.n += 1
        try:
            self.p.stdin.write(json.dumps({"jsonrpc": "2.0", "id": self.n, "method": method, "params": params}) + "\n")
            self.p.stdin.flush()
        except OSError:
            self.fail("connection closed")
        end = time.time() + TIMEOUT
        while time.time() < end:
            try:
                line = self.q.get(timeout=1)
            except queue.Empty:
                continue
            if line is None:
                self.fail("connection closed")
            try:
                d = json.loads(line)
            except ValueError:
                continue
            if d.get("id") == self.n:
                if "error" in d:
                    print("ERROR: " + json.dumps(d["error"]), file=sys.stderr)
                    self.close()
                    sys.exit(1)
                return d["result"]
        self.fail("no answer in %ss" % TIMEOUT)

    def fail(self, why):
        self.p.kill()
        detail = " ".join("".join(self.err)[-200:].split())
        if self.n <= 1:  # still connecting: the caller may retry
            raise Unreachable("%s; %s" % (why, detail))
        print("FigCraft connection lost (%s). %s" % (why, detail), file=sys.stderr)
        sys.exit(2)

    def tool(self, name, args):
        r = self.request("tools/call", {"name": name, "arguments": args})
        return r

    def close(self):
        try:
            self.p.stdin.close()
            self.p.wait(timeout=3)
        except Exception:
            self.p.kill()


def load(arg):
    if not arg:
        return {}
    if arg.startswith("@"):
        return json.load(open(arg[1:]))
    return json.loads(arg)


def show(result):
    bad = result.get("isError")
    for c in result.get("content", []):
        if c.get("type") == "text":
            print(c["text"])
        elif c.get("type") == "image":
            print("[image, %d bytes base64; use `shot` to save one]" % len(c.get("data", "")))
    return 1 if bad else 0


def main():
    a = sys.argv[1:]
    cfg = config()
    mode = "headless" if "headless" in str(cfg.get("tool", "")) else "window"
    if "--mode" in a:
        i = a.index("--mode")
        mode = a[i + 1]
        del a[i:i + 2]
    if not a or a[0] in ("-h", "--help"):
        print(__doc__)
        return 0
    c = connect(mode, cfg.get("ssh_host", "figcraft-pc"))
    op, rc = a[0], 0
    if op == "guide":
        print(c.info.get("instructions", ""))
    elif op == "tools":
        for t in c.request("tools/list", {})["tools"]:
            print("%s(%s)\n    %s" % (t["name"], ", ".join(t.get("inputSchema", {}).get("properties", {})),
                                    (t.get("description") or "").split(". ")[0]))
    elif op == "commands":
        rc = show(c.tool("list_commands", {"filter": a[1]} if len(a) > 1 else {"brief": True}))
    elif op == "call":
        rc = show(c.tool(a[1], load(a[2] if len(a) > 2 else "")))
    elif op == "cmd":
        rc = show(c.tool("run_command", {"command": a[1], "params": load(a[2] if len(a) > 2 else "")}))
    elif op == "batch":
        args = {"commands": load(a[1])}
        if len(a) > 2:
            args["label"] = a[2]
        rc = show(c.tool("batch", args))
    elif op == "shot":
        args = {"maxSize": int(a[3]) if len(a) > 3 else 1600}
        if len(a) > 2 and a[2] not in ("", "-"):
            args["ids"] = [int(x) if x.isdigit() else x for x in a[2].split(",")]
        r = c.tool("screenshot", args)
        img = next((x for x in r.get("content", []) if x.get("type") == "image"), None)
        if not img:
            rc = show(r) or 1
        else:
            os.makedirs(os.path.dirname(os.path.abspath(a[1])), exist_ok=True)
            with open(a[1], "wb") as f:
                f.write(base64.b64decode(img["data"]))
            print("saved %s (%d bytes)" % (a[1], os.path.getsize(a[1])))
    else:
        print("unknown: %s\n%s" % (op, __doc__), file=sys.stderr)
        rc = 2
    c.close()
    return rc


if __name__ == "__main__":
    sys.exit(main())
