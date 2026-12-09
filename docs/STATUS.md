# Status

One screen. Rewritten, not appended. Last updated: 2026-12-08 (planning session held in agentic-coding-master)

## Now
- d1-product-docs: T024 done (audit in docs/product/audit/: auth 35, data 16, backend 55, frontend 33 findings; two review rounds, sample holds). T025 done (docs/product/PRD.md, 43 jobs, 11 open questions, two review rounds). T026 done (docs/product/ERD.md, erd.html with Today and Target views, erd-today.png, erd-target.png; two review rounds). T027 done (docs/product/ARD.md, nine records ARD-1 to ARD-9, all proposed; two review rounds; detail moved out for the TRD). T028 done (TRD, README, roadmap). T029 done (ARD-9 rewritten for containers: Docker, FrankenPHP, Redis accepted; TRD R-40 to R-52, GOALS o1 and PRD Q-7 aligned; two fix rounds). All d1 tasks done; milestone closed and reviewed 2026-12-09 (status: done, next batch P26 to P31 under Proposed).
- Design direction chosen: **B2 Tinta** (`docs/mockups/option-b2-tinta.html`).
- m1-mockup-options is squash-merged into local `main`. `main` is ahead of origin and not pushed.
- `m2-ui-foundation` is **approved** and running unattended; `m3-student-pages` is proposed:
  `m2-ui-foundation` (T008 to T013: environment proof, tokens and font, gallery and student
  layout, all components in two parallel tasks, design pass) and `m3-student-pages` (T014 to
  T021). Specs are in `docs/specs/`.
- Toolkit updated: context guard (engineers hand off instead of running long, agents are never
  resumed), parallel parts, usage log per agent, no co-author line in commits.

## Next
- T023 done (34 new component tests in tests/Feature/Ui*ComponentsTest.php; phpunit 80 tests OK, pint clean). All m2 tasks are done; owner merges, then approves from Proposed (P12 to P20, P19 is now done) and m3.
- m2 is closed and reviewed (verdict fix, no blockers). Next: owner merges, then approves from Proposed (P12 to P20) and m3.
- After each m2 task: look at `orch_peak_ctx` and `agents` in `docs/USAGE.csv`; they are the
  numbers the context guard is tuned from.
- After m2 is merged: write the parallel parts for m3 into its spec, approve m3.

## Blocked
- FigCraft is not reachable. Not needed: the HTML mockup is the reference.

## Needs me
- d1 milestone close (opus reviews: security pass, code fix). Before merging d1: (1) runner commit a25db00 overwrote `_ide_helper_models.php` with a stub (DECISIONS 2026-12-08); restored from main in the close commit, check `git diff main...HEAD --stat` lists no such file. (2) Confirm the GitHub repo is private: the docs summarise a takeover path (default password, guessable NIS, no login throttle, classmates' NIS shown). (3) TRD is about 7 pages against a limit of 5, ERD slightly over; PRD S-12 and other new gaps have no audit id or severity; no `courses.pass_mark` in ERD or GOALS g1 though R-28 needs it; ARD Q-D1 reads as if composer.json already says ^8.4 (it says ^8.3). These are P26 to P29. (4) Audit gap: hard-coded Excel sheet-protection password at `app/Exports/admin/student/StudentsExport.php:235` and `teacher/TeachersExport.php:202` (P30). (5) npm audit: lodash-es high, katex and quill low, not from d1 (P24).
- T029 ARD-9 containers: answer the new open questions Q-D7 to Q-D10 (server size, other sites and an existing reverse proxy, domain and DNS, image registry) plus Q-D1 to Q-D4 and Q-D6; approve removing `predis/predis` and `laravel/sail` (unused; config selects phpredis). o1 grew from size S to M. ARD.md is now about 630 lines.
- T028 TRD and roadmap: closed by the planner (attempt cherry-picked, ERD.md label changed to must to match TRD.md section 3). Needs approval: TRD R-13 adds an HTML cleaner library (mews/purifier). Open: m3 spec calls the Livewire attempt page live (PRD Q-7); pass mark per subject is missing from the ERD (Q-8).
- T027 ARD: all nine records are proposed. Answer the open questions Q-D1 to Q-D6 in ARD-9 (production DB, backups, deploy target: a push to main deploys over SSH, runs migrate --force, no tests, no backup; .agentic.json says none). ARD-4 would add app/Actions/ (new base folder, needs approval). ARD-4/7 rebuild of the controller exam page overturns DECISIONS.md:24 if PRD Q-7 is answered as recommended.
- T026 ERD: answer Q-E1 (does every teacher have a NIP?), Q-E2 (one person both teacher and admin; recommended two accounts), Q-E3 (teachings per school year). Migration step 0 needs read-only duplicate checks on the real database (nis, nip, teachings): agents may not run them. Not click-tested: open docs/product/erd.html and click a box and a line in each view.
- T025 PRD: new gaps not in the audit: grades visible before release (S-11), classmates' NIS shown on the student classroom page, which with the default password is a login list (S-12; deserves a severity in auth.md), no grade download for teachers, no way to create an admin except seeders, dashboard hides unstarted exams (S-4). Homeroom teacher is not a role in the code (Q-1). Answer the 11 open questions in the PRD.
- T024 audit: worst findings are outside P16: students can open other students' attempts and see the answer key (auth A-11, A-12); teachers can act on other teachers' exams (A-14 to A-17); hard deletes cascade to answers and grades (data D-01); nis/nip not unique (D-02); question HTML rendered raw, stored XSS (frontend F-2); server never enforces exam time limit (backend B-16). Consider a fix task ahead of the docs. The m3 spec calls the Livewire attempt page live, but the live page is the controller + JS one (frontend F-1, Q-F1): correct the spec before m3.
- T024: a hook denied reads of files outside the workspace and some script runs; nothing was needed from them.
- T022 done (P12 to P15, P17 fixed; focus outline indigo 2px, lowest contrast 4.28:1 on tint-2). Try in a browser: confirm dialog with network offline should unlock and stay open; dropdown inside a table row is not clipped. Known: an open dropdown keeps tracking its trigger after first open; the confirm lock is also released by a failed request from any other Livewire component. `<x-ui.confirm loading>` never closes (gallery only). docs/ui/gallery.png was not re-rendered after round 1 (only behaviour changed).
- m2 close review: verdict fix, nine findings, now P12 to P20 in docs/TASKS.md (Proposed). Most important: P16 admin classroom Livewire actions have no admin check of their own (from main, not m2); P12 countdown trusts the device clock; P13 confirm dialog can be closed mid-submit.
- Milestone close scans were denied: run `.agentic/scripts/secret-scan.sh --history`, `npm audit --omit=dev` and `composer audit --locked` yourself. The phpunit config holds a fixed test application key (line 22); the scan will likely flag it. Accept it as a test value and make sure deployed environments use their own.
- Two read-only commands were refused by the approval-gate hook (`git merge-base` with the base branch name; a commit command whose text mentioned a key name). The review used `fcab6e2..HEAD`; the commit was redone without that text.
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
- m2 final close review (opus, whole branch): verdict fix, no blockers. New P21 to P25 in docs/TASKS.md Proposed (profile menu focus outline, error toasts auto-dismiss, confirm refocus, lodash-es high advisory, gate.py quote stripping). P16 still open (from main). History secret scan clean, composer audit clean; `npm audit --omit=dev` shows 3 advisories (lodash-es high, katex, quill), none from m2.

## Not verified yet
- `composer install` and Laravel tests with the static PHP 8.4 build (T008 finds out). If the
  migrations do not run on SQLite, page render tests in m3 need another plan.
- New Tailwind utilities (`bg-ink`, `rounded-ui`, `shadow-offset`, `font-ui`) are only generated once a view uses them; T010 shows it.
- Engineer handoff (T011 ran parallel parts A, B, C fine; no handoff was needed). Alpine bindings on ui components must be written `x-bind:attr` (Blade reads `:attr` as PHP); not yet in docs/ui/README.md.

## Last unattended run
2026-12-09 01:12, branch `agent/d1-product-docs`
- T024 docs: done (32.6 min, $15.1365)
- T025 docs: done (8.9 min, $3.6826)
- T026 docs: done (15.9 min, $5.1951)
- T027 docs: done (12.7 min, $4.7467)
- T028 docs: blocked then closed by the planner (16.7 min, $5.8434)
- T029 docs: done
- total through T028: $34.60
- left in this milestone: 0 open (milestone closed 2026-12-09)
