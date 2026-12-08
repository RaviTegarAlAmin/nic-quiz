# Status

One screen. Rewritten, not appended. Last updated: 2026-12-08 (planning session held in agentic-coding-master)

## Now
- Design direction chosen: **B2 Tinta** (`docs/mockups/option-b2-tinta.html`).
- m1-mockup-options is squash-merged into local `main`. `main` is ahead of origin and not pushed.
- Two milestones are written and **proposed**, waiting for the owner's approval in `docs/TASKS.md`:
  `m2-ui-foundation` (T008 to T013: environment proof, tokens and font, gallery and student
  layout, all components in two parallel tasks, design pass) and `m3-student-pages` (T014 to
  T021). Specs are in `docs/specs/`.
- Toolkit updated: context guard (engineers hand off instead of running long, agents are never
  resumed), parallel parts, usage log per agent, no co-author line in commits.

## Next
- Owner reads the two specs and sets `m2-ui-foundation` to `status: approved`, then `/run --max 1`
  for T008 (it proves install, build and tests work in a worktree; everything else depends on it).
- After each m2 task: look at `orch_peak_ctx` and `agents` in `docs/USAGE.csv`; they are the
  numbers the context guard is tuned from.
- After m2 is merged: write the parallel parts for m3 into its spec, approve m3.

## Blocked
- FigCraft is not reachable. Not needed: the HTML mockup is the reference.

## Needs me
- Approve m2 (and read the m3 task list).
- Push `main` when ready. `origin/main` already has one older commit with a co-author line and
  `origin/agent/m1-mockup-options` has 21; removing those needs a force push or deleting the
  remote branch, which only the owner does.
- School level for sample content: SMA classes (mockup) or grades 7 to 9 (admin dashboard code).
- Whether to delete the old controller-based exam attempt (`exam-attempt` routes and views).
- Allow or keep refusing the `impeccable` design skill launcher in unattended runs.

## Not verified yet
- `composer install` and Laravel tests with the static PHP 8.4 build (T008 finds out). If the
  migrations do not run on SQLite, page render tests in m3 need another plan.
- Whether the Instrument Sans package ships the width axis the mockup uses (T009).
- A real run with parallel parts and an engineer handoff (first seen in T011).

## Last unattended run
2026-12-08 14:50, branch `agent/m1-mockup-options`: T005 to T007 done, milestone closed, total $14.78.
Logged usage so far: $31.91 (`docs/USAGE.csv`).
