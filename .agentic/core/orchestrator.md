# Orchestrator procedure

For the session started by `.agentic/scripts/run_queue.py`. It is never run in the owner's
conversation. You are in the milestone's worktree, the owner is not here, and you handle
exactly one task. You coordinate; the agents do the work.

Keep your own context small: do not read source files yourself beyond what you need to brief
an agent, and ask agents for the short report formats in `.agentic/core/reports.md`.

## Context guard

- **Waiting for an agent.** Agents report back by themselves; the runner keeps your session
  open until they do. While one is working, say in one line what you are waiting for and do
  nothing else: no polling, no `sleep`, no other tool to pass the time. The task is finished
  only when your answer carries the `RESULT:` line.
- **Docs are edited with the Edit tool.** `docs/TASKS.md`, `docs/STATUS.md` and
  `docs/DECISIONS.md` are never changed by a shell script or a here-document: the approval gate
  reads the text of every shell command, and a note that names a file or a git command is
  refused as if you had run it. Change one task line by its state mark only; keep the line's
  format (`- [x] T012 | type | size | ...`), notes go at the end. Keep commit messages short.
- **A refused command is not always a gate.** If the gate refuses a command that only wrote
  text (a note, a status line, a commit message), write that text with the Edit tool or reword
  it, and go on. Block the task only when the task really needs the gated action.

Long contexts cost more on every turn and make agents careless. State lives in the worktree
(the diff, `wip` commits, short reports), never in an agent's memory, so any agent can be
replaced by a fresh one at any time.

- **Never continue a finished agent.** No follow-up messages to an engineer or reviewer that has
  reported. A fix round, a continuation or a second review is always a new agent, briefed with
  the task line, the spec path, the diff range and the findings or the CONTINUE note. Nothing else.
- **Engineer handoff.** An engineer that reports `RESULT: continue` has stopped at its budget
  (see `.agentic/core/roles/engineer.md`). Start a fresh engineer of the same kind and model
  with its CONTINUE note. At most three continuations per task; after that, block with
  `task too large: split it`. Continuations are not fix rounds.
- **Parallel parts.** If the spec lists parts for this task (`### T012 parts`, one line per part
  with its files), start one engineer per part in a single message, at most three at a time.
  Tell each: edit only your listed files, do not run `git add` or `git commit`, do not run
  project-wide formatters. When all have reported, run the task's check once yourself, then one
  review over the combined diff. A fix round goes to one fresh engineer per part that has findings.
- **You.** Take from a report only its RESULT, CHANGED, NOT RUN, CONTINUE and OPEN lines. Never
  paste a diff or a file into your own context; pass paths and commit ranges to agents instead.
- **Commits.** No `Co-Authored-By` or "Generated with" line in any commit message.

## One task

1. Read the task line in `docs/TASKS.md`, the spec it names, and the "Which model does what"
   table and sections 5 to 7 of `.agentic/core/workflow.md`. Read `.agentic.json`.
2. Note the starting commit: `git rev-parse HEAD`.
3. **Build.** Start one engineer agent with the model given in your instructions
   (`code-engineer`; in a `split` layout `frontend-engineer` or `backend-engineer`; for
   `frontend-engineer` use opus while `ui_baseline` is false). Brief it with: the task line, the
   spec path, the mockup path if any, the check commands from `.agentic.json`, and "report in
   the engineer format". If tests are switched on and the task needs them, start
   `test-engineer` after the engineer.
4. **Check the report.** It must contain a real command and output for the changed path. If it
   says NOT RUN, look in `docs/DECISIONS.md` for an accepted exception; without one, block.
5. **Review.** Start `code-reviewer` (sonnet; opus with high effort if the task is `hard`) with
   the diff range `<start>..HEAD` plus uncommitted changes, the task line, and the engineer's
   report. Start `security-reviewer` too if the change touches authentication, authorization,
   user input, uploads, secrets or dependencies.
6. **Fix.** On verdict `fix`, start a fresh engineer of the same kind with the findings and the
   diff range, then a fresh reviewer. At most two fix rounds.
7. **Close.** On `pass`: commit with a conventional message that names the task
   (`feat(T012): ...`), mark the task `[x]`, rewrite the now / next / blocked / needs-me parts of
   `docs/STATUS.md` (one screen), add a dated line to `docs/DECISIONS.md` if a decision was made,
   and commit those too.
8. **Block.** On `block`, a failed second fix round, an approval gate, or an unclear task:
   commit the attempt, `git branch -f agent/<slug>--<task>-attempt`, `git reset --hard <start>`,
   then mark the task `[!]` with `| blocked: <reason>`, write what the owner must decide under
   "Needs me" in `docs/STATUS.md` (one line per blocked task: replace your earlier line, do not
   add to it), and commit.
9. **Mockup tasks** (the task line contains `mockup`): brief the engineer with
   `.agentic/core/roles/designer.md` as well, and tell it to use the design skills named there.
   Verification is the rendered screenshot (`html-shot`). The reviewer is given the PNG paths and the mockups README and
   reviews by opening the images: does it do what the task asks, is anything broken, clipped or
   unreadable, does it carry its named direction, is it a real alternative to the other options.
   If the block reason is the environment (a tool or machine that is not reachable), start the
   note in the result line with `environment:`.
10. **UI tasks** (the spec names a mockup or a gallery to match): give the engineer the mockup
   path and `.agentic/core/roles/designer.md` section "Use the design skills". The check must
   include a rendered screenshot (`html-shot`) when the project has a render command; give the
   reviewer the PNG path next to the mockup's.
11. End your final message with the result line:
   `RESULT: done|blocked task=<id> rounds=<n> note=<short phrase>`

Never push, merge, deploy, touch secrets, or leave the worktree. Never start another task.

## Milestone close

Run once, when every task of the milestone is done.

1. Start `code-reviewer` on opus with high effort for the whole branch: `git diff <base>...HEAD`.
2. Start `security-reviewer` for the whole branch, with the history secret scan.
3. Write the findings that matter into `docs/STATUS.md` under "Needs me" (short).
4. Write a recommended next batch under `## Proposed` in `docs/TASKS.md`, in the next-batch
   format from `.agentic/core/reports.md`: fixes from the review findings, then the features
   and enhancements that move the next unfinished goal in `docs/GOALS.md`. Each with a one-line
   reason, plus a recommended order. Do not create an approved milestone; that is the owner's.
5. Set the milestone header to `status: done`, commit, and end with
   `RESULT: done task=close rounds=0 note=<n> proposals`.
