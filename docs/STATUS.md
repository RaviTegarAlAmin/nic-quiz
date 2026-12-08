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
- m2 tasks T008 to T013 are done. Next: the planner assesses the branch (milestone review) before the owner merges.
- When m2 closes: the planner assesses the branch before the owner merges.
- After each m2 task: look at `orch_peak_ctx` and `agents` in `docs/USAGE.csv`; they are the
  numbers the context guard is tuned from.
- After m2 is merged: write the parallel parts for m3 into its spec, approve m3.

## Blocked
- FigCraft is not reachable. Not needed: the HTML mockup is the reference.

## Needs me
- After any `composer install` in a worktree, discard `_ide_helper*.php` changes (the install regenerates them).
- Read the m3 task list before m2 is merged.
- Other clones of this repo must be re-cloned or reset: history was rewritten on 2026-12-08.
- Allow or keep refusing the `impeccable` design skill launcher in unattended runs.
- T009 added the npm dependency `@fontsource-variable/instrument-sans` (project rule: dependencies need approval). Confirm it, or tell me to host the woff2 files by hand.
- Scans were denied in T009: run `.agentic/scripts/secret-scan.sh` and `npm audit --omit=dev` yourself.
- T010: `php artisan test` prints a `file_get_contents` warning on every test (also ExampleTest); cause not found, `vendor/bin/phpunit` is clean. The gallery render-to-file test needs `npm run build` and no `public/hot`, else it skips.
- T011: nothing for you; the 390 screenshot is only checked for overflow by html-shot, not by eye (look at storage/app/ui/gallery-390.png if you want).
- T012: `ui/toast` renamed `ui/toast-legacy` (one admin usage updated); the new `ui/toast` is the B2 one. Focus trap, Escape and the layout's dispatched toasts are read-through only (no browser): try them. No render test for timer `bind` mode or the question grid's Alpine slot mode. m3 must use the grid's rule (essay counts as answered when trimmed text is not empty); exam-attempt.js still counts whitespace as answered. `app.css:13` makes `[x-cloak]` a no-op. Give `x-ui.tabs` a fixed `id` under Livewire. docs/ui/README.md does not list the T012 components yet.
- `resources/views/welcome.blade.php:10-11` still loads Figtree from fonts.bunny.net (old page, left alone).

- T013: type scale is now named sizes (see docs/ui/README.md); all text token pairs are at least 4.5:1. The `impeccable` skill files are outside the workspace and were refused. Gallery vs mockup was compared by the engineer only; the reviewer saw scaled-down images, so look at docs/ui/gallery.png and storage/app/ui/gallery-390.png. Busy tables and pagination dim to opacity-50 (below 4.5:1 while loading).

## Not verified yet
- `composer install` and Laravel tests with the static PHP 8.4 build (T008 finds out). If the
  migrations do not run on SQLite, page render tests in m3 need another plan.
- New Tailwind utilities (`bg-ink`, `rounded-ui`, `shadow-offset`, `font-ui`) are only generated once a view uses them; T010 shows it.
- Engineer handoff (T011 ran parallel parts A, B, C fine; no handoff was needed). Alpine bindings on ui components must be written `x-bind:attr` (Blade reads `:attr` as PHP); not yet in docs/ui/README.md.

## Last unattended run
2026-12-08 20:18, branch `agent/m2-ui-foundation`
- T008 chore: blocked (5.7 min, $1.9056)
- total: $1.91
- left in this milestone: 5 open, 1 blocked
- blocked: T008 (see docs/TASKS.md and 'Needs me' above)
