---
name: handoff
description: Write the state of the work into git so that any model or device can continue. Rewrites docs/STATUS.md and records decisions. Use at the end of a session, before switching device or model, or when the owner asks where things stand.
---

The project's own rules win.

1. Look at what actually happened: `git status`, `git log` since the last STATUS update,
   `.agentic/scripts/wt.sh list`, `.agentic/scripts/run.sh status`, and `docs/TASKS.md`.
2. Rewrite `docs/STATUS.md` from scratch, one screen, keeping its headings:
   - **Now**: what is in progress, on which branch and worktree.
   - **Next**: the next two or three steps, concrete enough to start cold.
   - **Blocked**: what is stuck and why.
   - **Needs me**: decisions and approvals waiting for the owner, most urgent first.
   Keep the "Last unattended run" section as it is; the runner owns it.
3. Add one dated line to `docs/DECISIONS.md` for each decision made this session (newest first).
   A decision is a choice someone could later ask "why": not a list of what was done.
4. Never write session logs, transcripts or secrets into the repo.
5. Commit on the current worktree branch. If the only changes are these docs and the owner is
   present, ask whether to commit them to the base branch instead.
6. Tell the owner in three lines: where things stand, what is next, what needs them.
