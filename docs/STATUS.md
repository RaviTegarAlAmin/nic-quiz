# Status

One screen. Rewritten, not appended. Last updated: 2026-12-08 (planning session held in agentic-coding-master)

## Now
- Design direction chosen: **B2 Tinta** (`docs/mockups/option-b2-tinta.html`).
- m1-mockup-options is squash-merged into local `main`. `main` is ahead of origin and not pushed.
- `m2-ui-foundation` is **approved** and running unattended; `m3-student-pages` is proposed:
  `m2-ui-foundation` (T008 to T013: environment proof, tokens and font, gallery and student
  layout, all components in two parallel tasks, design pass) and `m3-student-pages` (T014 to
  T021). Specs are in `docs/specs/`.
- Toolkit updated: context guard (engineers hand off instead of running long, agents are never
  resumed), parallel parts, usage log per agent, no co-author line in commits.

## Next
- T008 runs first, alone (it proves install, build and tests work in a worktree); then the rest of m2.
- When m2 closes: the planner assesses the branch before the owner merges.
- After each m2 task: look at `orch_peak_ctx` and `agents` in `docs/USAGE.csv`; they are the
  numbers the context guard is tuned from.
- After m2 is merged: write the parallel parts for m3 into its spec, approve m3.

## Blocked
- FigCraft is not reachable. Not needed: the HTML mockup is the reference.

## Needs me
- T008 blocked: review passed, but the approval-gate hook refused the commit (secrets file; likely the test-only APP_KEY in phpunit.xml). The attempt is uncommitted in the worktree (phpunit.xml, tests/Feature/ExampleTest.php, docs/DECISIONS.md). Commit it yourself or move the key out of phpunit.xml. After any `composer install`, discard `_ide_helper*.php` changes.
- Read the m3 task list before m2 is merged.
- Other clones of this repo must be re-cloned or reset: history was rewritten on 2026-12-08.
- Allow or keep refusing the `impeccable` design skill launcher in unattended runs.

## Not verified yet
- `composer install` and Laravel tests with the static PHP 8.4 build (T008 finds out). If the
  migrations do not run on SQLite, page render tests in m3 need another plan.
- Whether the Instrument Sans package ships the width axis the mockup uses (T009).
- A real run with parallel parts and an engineer handoff (first seen in T011).

## Last unattended run
2026-12-08 20:18, branch `agent/m2-ui-foundation`
- T008 chore: blocked (5.7 min, $1.9056)
- total: $1.91
- left in this milestone: 5 open, 1 blocked
- blocked: T008 (see docs/TASKS.md and 'Needs me' above)
