# Workflow

Every rule here is a default. **The project wins**: if the project's own instruction files
(`CLAUDE.md`, `AGENTS.md`, `.agents/`, `.ai/rules/`, README) say otherwise, follow the project and
note the difference in your report. The approval gates in section 6 are the one exception: a
project may add gates, never remove them.

## 1. Session start

Read, in this order, before doing anything else:

1. The project's instruction files.
2. `docs/STATUS.md` (where things stand, what needs the owner).
3. `.agentic.json` (kickoff choices, check commands, models).
4. `docs/TASKS.md` (the queue) and, for direction, `docs/GOALS.md`.

If `.agentic.json` has `"kickoff_done": false`, run the kickoff (skill `kickoff`, or ask the owner
the questions in `.agentic/core/roles/kickoff.md`) before building anything.

## 2. Where work happens: always a worktree

No change is made in the main checkout. The owner has it open; leave it alone.

- `.agentic/scripts/wt.sh new <slug>` creates (or reuses) the worktree
  `<projects>/.worktrees/<repo>/<slug>` on branch `agent/<slug>` and prints its path.
- One worktree per milestone; its tasks stack as commits on that branch.
- After creating one, run `commands.install` from `.agentic.json` inside it, if set.
- Nothing is merged into the base branch by an agent. The branch is pushed; the owner merges.
- `.agentic/scripts/wt.sh clean` removes worktrees whose branch is already merged and that have
  no uncommitted changes.

Exception: the first setup of the toolkit itself (`new-project`) writes to the main checkout,
because no worktree tooling exists there yet.

## 3. Planning: goals, milestones, tasks

- `docs/GOALS.md`: long-term goals and milestones, each with a "done when".
- `docs/TASKS.md`: the short-term queue. One line per task:

  `- [ ] T012 | feat | hard | Short title | done when: <observable check> | after: T011`

  - state: `[ ]` todo, `[~]` doing, `[x]` done, `[!]` blocked (append `| blocked: <reason>`)
  - type: `fix`, `feat`, `enhance`, `chore`
  - size: `boilerplate` or `hard`
  - `after:` is optional; a task is skipped while a task it depends on is not done
- A milestone header reads `## Milestone: <slug> | status: approved` (or `proposed`, `done`).
  Only the owner sets `approved`. Agents never run tasks from a milestone that is not approved
  and never run anything under `## Proposed`.
- A task should be small enough to build, check and review in one sitting. If it is not, split it.
- A task whose work falls into groups of files that do not overlap may list them in its spec
  under `### <task id> parts` (`- A: <files or folder> - <what>`). The orchestrator then builds
  the parts with parallel engineers (at most three at a time) and reviews them as one diff.

## 4. The task loop

For one task:

1. **Understand.** Read the task line, the spec it points to (`docs/specs/`), the mockup if it is
   UI work, and the code it touches. If the task is unclear, do not guess: mark it blocked with
   the question.
2. **Build.** One engineer does the work in the worktree (roles: `.agentic/core/roles/`).
3. **Verify.** Section 5. Not optional.
4. **Review.** `code-reviewer` on the task's diff. `security-reviewer` as well when the change
   touches authentication, authorization, user input handling, file upload, secrets, or
   dependencies.
5. **Fix.** At most two rounds of fixes, each by a fresh engineer. Still failing: block the task
   (step 7). An engineer that runs long hands off to a fresh one (`RESULT: continue`); agents
   are never resumed. See "Context guard" in `.agentic/core/orchestrator.md`.
6. **Close.** Commit on the worktree branch, mark the task `[x]`, update `docs/STATUS.md`, add a
   line to `docs/DECISIONS.md` if a decision was made.
7. **Block.** Keep the attempt on a side branch `agent/<slug>--<task>-attempt`, return the
   milestone branch to where it was before the task, mark the task `[!]` with the reason, and
   put what the owner must decide under "Needs me" in `docs/STATUS.md`.

### Which model does what

Hard-coded for Claude for now (see `models` in `.agentic.json`); other tools use their closest
equivalents.

| Work | Model, effort |
|---|---|
| Orchestration (the unattended runner session) | sonnet, medium |
| Engineer, task is `feat` or `hard` | opus, medium |
| Engineer, anything else | sonnet, medium |
| Frontend engineer while `ui_baseline` is false | opus, medium |
| Code review of one task | sonnet, medium (opus, high if the task is `hard`) |
| Milestone review, security review | opus, high |
| Tests, devops templates | sonnet, medium |

## 5. Verification

Before a task is reported done, **the changed path was actually run**, and the report contains
the exact command and its real output (trimmed, not paraphrased).

- Use checks that need no server: a CLI run, a build, a script, a linter, a test client. Nothing
  may listen on a port.
- Use the project's commands from `.agentic.json` (`commands.lint`, `build`, `test`, `run`) when
  they cover the change.
- Test suites are optional and chosen per project (`tests` in `.agentic.json`). This check is not.
- If the path cannot be run (runtime missing, project rules forbid it, needs a secret or a
  deploy), the report says **NOT RUN**, why, and the exact command for the owner. A task that was
  not run is never reported as done; it is closed as `[x]` only if the owner has accepted
  "NOT RUN" for that kind of change in `docs/DECISIONS.md`, otherwise it is blocked.

## 6. Approval gates

Always stop and ask the owner first:

- any deploy or publish
- anything that reads, writes or sends secrets (`.env`, `.dev.vars`, keys, tokens, secret stores)
- force pushes, deleting remote branches
- deleting data (dropping or truncating tables, wiping databases or storage, fresh migrations)
- creating a public repo or making one public
- anything outside the project's workspace

When the owner is not there (unattended run): do not do it, do not work around it. Record it
under "Needs me" in `docs/STATUS.md`, block the task, and go on.

## 7. State lives in git

- `docs/STATUS.md`: one screen, rewritten each time: now / next / blocked / needs me.
- `docs/DECISIONS.md`: one dated line per decision, newest first.
- `docs/GOALS.md`, `docs/TASKS.md`: the plan.
- `docs/USAGE.csv`: one line per unattended task (models, tokens, cost, duration, result, and
  the largest context and turn count of the orchestrator and of each agent it started).
- `.agentic.json`: kickoff choices and commands.

Never commit session logs, transcripts or secrets. Commit messages carry no AI co-author or
"generated with" line: the owner is the only contributor.

## 8. Session end

Rewrite `docs/STATUS.md` so that someone with no memory of this session can continue: what was
done, what is next, what is blocked and why, what needs the owner. Commit it with the work.

## 9. Unattended runs

`.agentic/scripts/run_queue.py` is started by the owner from the main checkout (in `tmux`). It
takes the first approved milestone with open tasks, works in that milestone's worktree, and runs
one fresh headless session per task, each following section 4. It stops after
`unattended.max_tasks` tasks (default 5), when the queue is empty, or when everything left is
blocked or waiting on a blocked task. It then writes "Last unattended run" into `docs/STATUS.md`,
logs usage, and pushes the `agent/<slug>` branch (never the base branch, never forced).

When the last task of a milestone closes, one more session reviews the whole branch and writes a
recommended next batch under `## Proposed` in `docs/TASKS.md`, grouped as fix / feat / enhance,
each with a one-line reason. Nothing proposed runs until the owner approves it.
