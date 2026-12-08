#!/usr/bin/env python3
"""Drive FigCraft on the owner's PC from the command line (its MCP server over ssh).

  figcraft.py tools                          list the tools
  figcraft.py guide                          the server's own instructions (read once)
  figcraft.py commands [filter]              list commands with their parameters
  figcraft.py call <tool> [json | @file]     call a tool, print its text result
  figcraft.py cmd <command> [json | @file]   run one command (run_command)
  figcraft.py batch @file [label]            run a list of commands as one undo step
  figcraft.py shot <out.png> [ids] [maxSize] save a screenshot (page, or comma-separated layer ids)
  figcraft.py stop                           close the connection now

  --mode window|headless   default from mockup.tool in .agentic.json (window: the open FigCraft window)

All calls share ONE ssh connection, kept by a small background helper that starts on the first
call and ends after 10 idle minutes. (Each new connection opens a console window on the PC, so
one connection per call is not acceptable.) The helper is reached through a unix socket file in
/tmp; it does not listen on a network port.

FigCraft only answers while the owner is logged in on the PC. On "not reachable": say so and
stop, do not debug the connection. Exit 0 ok, 1 tool error, 2 could not connect.
"""
import base64
import json
import os
import queue
import socket
import subprocess
import sys
import threading
import time

TIMEOUT = 120      # seconds to wait for one answer
IDLE = 600         # the helper closes the connection after this many idle seconds


class Unreachable(Exception):
    pass


class ToolError(Exception):
    pass


def config():
    try:
        top = subprocess.run(["git", "rev-parse", "--show-toplevel"], capture_output=True, text=True).stdout.strip()
        return json.load(open(os.path.join(top, ".agentic.json"))).get("mockup") or {}
    except (OSError, ValueError):
        return {}


def sock_path(mode, host):
    return "/tmp/agentic-figcraft-%d-%s-%s.sock" % (os.getuid(), host, mode)


class Link:
    """One ssh connection to the FigCraft MCP server."""

    def __init__(self, mode, host):
        self.p = subprocess.Popen(["ssh", "-T", "-o", "BatchMode=yes", "-o", "ConnectTimeout=25",
                                   "-o", "ServerAliveInterval=30", host, mode],
                                  stdin=subprocess.PIPE, stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True, bufsize=1)
        self.q, self.err, self.n = queue.Queue(), [], 0
        threading.Thread(target=self._read, daemon=True).start()
        threading.Thread(target=lambda: [self.err.append(x) for x in self.p.stderr], daemon=True).start()
        self.info = self.request("initialize", {"protocolVersion": "2025-06-18", "capabilities": {},
                                                "clientInfo": {"name": "agentic-figcraft", "version": "0"}})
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
            self.lost("connection closed")
        end = time.time() + TIMEOUT
        while time.time() < end:
            try:
                line = self.q.get(timeout=1)
            except queue.Empty:
                continue
            if line is None:
                self.lost("connection closed")
            try:
                d = json.loads(line)
            except ValueError:
                continue
            if d.get("id") == self.n:
                if "error" in d:
                    raise ToolError(json.dumps(d["error"]))
                return d["result"]
        self.lost("no answer in %ss" % TIMEOUT)

    def lost(self, why):
        self.p.kill()
        raise Unreachable("%s; %s" % (why, " ".join("".join(self.err)[-200:].split())))

    def close(self):
        try:
            self.p.stdin.close()
            self.p.wait(timeout=3)
        except Exception:
            self.p.kill()


def serve(mode, host):
    """Background helper: hold one connection, answer requests from the socket, one at a time."""
    path = sock_path(mode, host)
    link, last = None, ""
    for _ in range(4):  # the link (ssh through Tailscale) sometimes times out while connecting
        try:
            link = Link(mode, host)
            break
        except Unreachable as e:
            last = str(e)
            time.sleep(2)
    if os.path.exists(path):
        os.unlink(path)
    srv = socket.socket(socket.AF_UNIX)
    old = os.umask(0o077)
    srv.bind(path)
    os.umask(old)
    srv.listen(8)
    srv.settimeout(IDLE)
    try:
        while True:
            try:
                conn, _ = srv.accept()
            except socket.timeout:
                break
            with conn, conn.makefile("rw") as f:
                try:
                    req = json.loads(f.readline())
                    if link is None:
                        raise Unreachable(last)
                    if req["method"] == "_stop":
                        f.write(json.dumps({"ok": {}}) + "\n")
                        break
                    if req["method"] == "_info":
                        out = {"ok": link.info}
                    else:
                        out = {"ok": link.request(req["method"], req.get("params") or {})}
                except ToolError as e:
                    out = {"tool_error": str(e)}
                except Unreachable as e:
                    out = {"unreachable": str(e)}
                except Exception as e:  # malformed request
                    out = {"tool_error": "bad request: %s" % e}
                try:
                    f.write(json.dumps(out) + "\n")
                    f.flush()
                except OSError:
                    pass
                if "unreachable" in out:
                    break
    finally:
        srv.close()
        if os.path.exists(path):
            os.unlink(path)
        if link:
            link.close()


def ask(mode, host, method, params=None, start=True):
    path = sock_path(mode, host)
    for attempt in range(2):
        s = socket.socket(socket.AF_UNIX)
        try:
            s.connect(path)
        except OSError:
            s.close()
            if not start or attempt:
                raise Unreachable("no connection helper")
            subprocess.Popen([sys.executable, os.path.abspath(__file__), "--serve", mode, host],
                             stdin=subprocess.DEVNULL, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
                             start_new_session=True)
            end = time.time() + 130
            while time.time() < end and not os.path.exists(path):
                time.sleep(0.3)
            continue
        with s, s.makefile("rw") as f:
            s.settimeout(TIMEOUT + 30)
            f.write(json.dumps({"method": method, "params": params or {}}) + "\n")
            f.flush()
            line = f.readline()
        if not line:
            raise Unreachable("the connection helper stopped")
        out = json.loads(line)
        if "unreachable" in out:
            raise Unreachable(out["unreachable"])
        if "tool_error" in out:
            raise ToolError(out["tool_error"])
        return out["ok"]
    raise Unreachable("could not start the connection helper")


def load(arg):
    if not arg:
        return {}
    if arg.startswith("@"):
        return json.load(open(arg[1:]))
    return json.loads(arg)


def show(result):
    for c in result.get("content", []):
        if c.get("type") == "text":
            print(c["text"])
        elif c.get("type") == "image":
            print("[image, %d bytes base64; use `shot` to save one]" % len(c.get("data", "")))
    return 1 if result.get("isError") else 0


def main():
    a = sys.argv[1:]
    if a[:1] == ["--serve"]:
        serve(a[1], a[2])
        return 0
    cfg = config()
    mode = "headless" if "headless" in str(cfg.get("tool", "")) else "window"
    if "--mode" in a:
        i = a.index("--mode")
        mode = a[i + 1]
        del a[i:i + 2]
    if not a or a[0] in ("-h", "--help"):
        print(__doc__)
        return 0
    host = cfg.get("ssh_host", "figcraft-pc")

    def tool(name, args):
        return ask(mode, host, "tools/call", {"name": name, "arguments": args})

    op, rc = a[0], 0
    try:
        if op == "stop":
            try:
                ask(mode, host, "_stop", start=False)
                print("connection closed")
            except Unreachable:
                print("no connection was open")
        elif op == "guide":
            print(ask(mode, host, "_info").get("instructions", ""))
        elif op == "tools":
            for t in ask(mode, host, "tools/list")["tools"]:
                print("%s(%s)\n    %s" % (t["name"], ", ".join(t.get("inputSchema", {}).get("properties", {})),
                                        (t.get("description") or "").split(". ")[0]))
        elif op == "commands":
            rc = show(tool("list_commands", {"filter": a[1]} if len(a) > 1 else {"brief": True}))
        elif op == "call":
            rc = show(tool(a[1], load(a[2] if len(a) > 2 else "")))
        elif op == "cmd":
            rc = show(tool("run_command", {"command": a[1], "params": load(a[2] if len(a) > 2 else "")}))
        elif op == "batch":
            args = {"commands": load(a[1])}
            if len(a) > 2:
                args["label"] = a[2]
            rc = show(tool("batch", args))
        elif op == "shot":
            args = {"maxSize": int(a[3]) if len(a) > 3 else 1600}
            if len(a) > 2 and a[2] not in ("", "-"):
                args["ids"] = [int(x) if x.isdigit() else x for x in a[2].split(",")]
            r = tool("screenshot", args)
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
    except ToolError as e:
        print("ERROR: %s" % e, file=sys.stderr)
        rc = 1
    except Unreachable as e:
        print("FigCraft not reachable (%s). The PC may be off or logged out." % e, file=sys.stderr)
        rc = 2
    return rc


if __name__ == "__main__":
    sys.exit(main())
