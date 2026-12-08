---
name: run
description: Start the task runner for approved tasks, outside this conversation. Use when the owner says to build, run the queue, work on the milestone, or run a task. Task runs are never done inside the owner's conversation.
argument-hint: "[--max N] [--task T012] [--milestone slug]"
---

The owner's conversation is for planning and decisions. Building happens in a separate headless
session started by the runner, on its own model, so this conversation stays clean.

1. Check there is something to run: `.agentic/scripts/run.sh --dry-run $ARGUMENTS`.
   If it says nothing is runnable, tell the owner why (no approved milestone, tasks blocked).
2. Tell the owner what will run (milestone, first task, how many tasks at most) and that the
   branch `agent/<slug>` will be pushed at the end. Start it only when they say yes.
3. Start it: `.agentic/scripts/run.sh $ARGUMENTS`. It returns at once; the work goes on in tmux.
4. Do not wait for it and do not do any of its tasks yourself. Tell the owner to open a second
   terminal tab in the project folder and run `.agentic/scripts/run.sh watch` to follow it
   (Ctrl-C there stops watching, not the run). `.agentic/scripts/run.sh status` gives a snapshot.
5. When asked for results later: read "Last unattended run" in the worktree's `docs/STATUS.md`
   and the last rows of its `docs/USAGE.csv`, and summarise them.
