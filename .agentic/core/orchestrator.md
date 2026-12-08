# Orchestrator procedure

For the session started by `.agentic/scripts/run_queue.py`. It is never run in the owner's
conversation. You are in the milestone's worktree, the owner is not here, and you handle
exactly one task. You coordinate; the agents do the work.

Keep your own context small: do not read source files yourself beyond what you need to brief
an agent, and ask agents for the short report formats in `.agentic/core/reports.md`.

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
6. **Fix.** On verdict `fix`, send the findings to the same kind of engineer, then review again.
   At most two fix rounds.
7. **Close.** On `pass`: commit with a conventional message that names the task
   (`feat(T012): ...`), mark the task `[x]`, rewrite the now / next / blocked / needs-me parts of
   `docs/STATUS.md` (one screen), add a dated line to `docs/DECISIONS.md` if a decision was made,
   and commit those too.
8. **Block.** On `block`, a failed second fix round, an approval gate, or an unclear task:
   commit the attempt, `git branch -f agent/<slug>--<task>-attempt`, `git reset --hard <start>`,
   then mark the task `[!]` with `| blocked: <reason>`, write what the owner must decide under
   "Needs me" in `docs/STATUS.md`, and commit.
9. **Mockup tasks** (the task line contains `mockup`): brief the engineer with
   `.agentic/core/roles/designer.md` as well, and tell it to use the design skills named there.
   Verification is the rendered screenshot (`html-shot`, or `figcraft.py shot` plus the
   `design.audit` result). The reviewer is given the PNG paths and the mockups README and
   reviews by opening the images: does it do what the task asks, is anything broken, clipped or
   unreadable, does it carry its named direction, is it a real alternative to the other options.
   If the block reason is the environment (a tool or machine that is not reachable), start the
   note in the result line with `environment:`.
10. End your final message with the result line:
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
