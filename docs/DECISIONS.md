# Decisions

One line per decision, newest first: `YYYY-MM-DD | decision | why`

2026-12-09 | The project is containerised: FrankenPHP app image, MySQL and Redis in Docker compose; Redis is used | owner: the project must move between servers easily; Octane stays possible
2026-12-09 | The live exam attempt is the controller page with Alpine.js, not the Livewire one (corrects the line of 2026-12-08); m3 rebuilds that page | owner, and StudentExamController.php:103
2026-12-09 | Roadmap from the TRD is parked until the owner has read the documents | owner
2026-12-09 | T028 closed by the planner: the attempt was complete and blocked only on one label (ERD.md said recommended where TRD.md says must); attempt cherry-picked and the label fixed | third fix round not allowed by the workflow; a one-word change
2026-12-08 | T022: dropdown uses x-anchor.fixed without x-teleport (teleport would break the dialog focus trap and outside-click); modal close lock is named closeLocked | clipping fixed without new dependencies
2026-12-08 | m2 gets a short fix run (T022, T023) before it is merged; P16 (admin classroom authorization) goes to the auth milestone | owner
2026-12-08 | npm dependency @fontsource-variable/instrument-sans is confirmed | owner
2026-12-08 | B2 type scale is a set of named Tailwind font sizes (caption to clock); half-pixel mockup sizes merged into the nearest step | one scale instead of arbitrary pixel values
2026-12-08 | T012: ui/toast renamed ui/toast-legacy (spec statement 8); ui/modal and ui/side-panel are overlays with a focus trap, not the mockup's inline drawer and confirm; exam option is a native radio in a label | accessibility (statement 7)
2026-12-08 | T011: arbitrary pixel sizes from the mockup (text-[13.5px], h-[38px], text-[46px] ...) stay in the components; no type-scale tokens yet; T013 decides the scale and edits every file | spec says no one-off sizes, but the values match the mockup and are consistent; a scale is a design-pass call
2026-12-08 | T011: button loading under Livewire is `wire:loading.attr="disabled" wire:loading.class="is-loading"` (Livewire allows one attribute per wire:loading.attr); Alpine uses x-bind:data-loading plus x-bind:disabled | blocks Enter/Space re-fire during a request
2026-12-08 | T009: added npm dependency @fontsource-variable/instrument-sans ^5.3.1 (OFL, no install scripts, ships wdth 75-100 and wght 400-700) to self-host Instrument Sans through Vite; the mockup status colour `none` is `idle` in Tailwind (`--none` stays the CSS variable) | the spec asks for Vite self-hosting and names no package; `none` would clash with outline-none and bg-none; owner to confirm the dependency
2026-12-08 | T008 closed by the planner: its work passed review and was only stopped by a toolkit gate that read ".env" in the commit message; planner reran `php artisan test` (pass, migrations on SQLite) and `php artisan view:cache` (pass) | false block, fixed in the toolkit
2026-12-08 | phpunit.xml sets DB_CONNECTION=sqlite, DB_DATABASE=:memory: and a fixed test-only APP_KEY as defaults (not force="true", so a real environment variable still wins); feature tests use RefreshDatabase, so all migrations run on in-memory SQLite; with no .env, PHPUnit shows a "file_get_contents(.env)" warning per feature test, which is expected and not a failure | with no .env the suite otherwise hits the default sqlite file path and throws MissingAppKeyException; the key is only for tests, never for a real environment
2026-12-08 | In worktrees, `composer install` cannot regenerate the IDE helpers: its post-autoload-dump `ide-helper:models` has no schema (no .env, no database), prints a QueryException per model and strips the column docs from `_ide_helper_models.php`; discard that change (`git checkout -- _ide_helper.php _ide_helper_models.php`), never commit it | agents may not touch a real database, so the helpers are regenerated only in the owner's checkout
2026-12-08 | Agents cannot check pages in a browser in worktrees; UI is checked through `npm run build`, `php artisan view:cache` and feature tests on in-memory SQLite | unattended runs may not open a port (`.agentic/core/workflow.md` section 5), so no `php artisan serve` or `npm run dev`, and a worktree has no .env and no MySQL to serve real pages from
2026-12-08 | m2-ui-foundation approved by the owner; it runs unattended and is assessed after it closes | owner
2026-12-08 | Sample content uses grades 7 to 9 (SMP), not the mockup's SMA classes | owner
2026-12-08 | The old controller-based exam attempt stays as it is; refactor later | owner
2026-12-08 | History on GitHub rewritten once (force push of main, agent/m1-mockup-options, chore/upgrade-laravel-13-boost) to drop co-author lines; old tips kept locally as `backup/*` branches | owner asked for it
2026-12-08 | Design direction is B2 Tinta (`docs/mockups/option-b2-tinta.html`) | owner's pick
2026-12-08 | In milestone worktrees agents may run composer install, npm ci, npm run build, artisan view commands, tests on in-memory SQLite, and migrations for that test setup; never against a real database, never in the main checkout | a UI rebuild cannot be checked without building and rendering; supersedes the provisional kickoff line below for worktrees
2026-12-08 | Instrument Sans is self-hosted through Vite | exams must not depend on an outside host
2026-12-08 | The live exam attempt is the Livewire one (route `exams.attempt`); the controller one (`exam-attempt`) is not rebuilt | owner
2026-12-08 | "Student pages" includes login and the shared profile page | students see them
2026-12-08 | Order: components and target structure first (m2), student pages (m3), structure cleanup (m4); B2 tokens are added beside the old palettes | teacher and admin pages must keep working until their turn
2026-12-08 | No AI co-author line in commits; the 9 unpushed toolkit commits on main were rewritten to drop it and m1 was squash-merged (old state: branch `backup/main-before-cleanup`) | the owner is the only contributor
2026-12-08 | Round 2 of mockups: three toned-down options in the Arena family (B1 Kertas, B2 Tinta, B3 Lembut), each with student dashboard, exam page, admin Data Siswa and components | the owner picked Arena and wants it usable for the admin application; two reference screenshots given
2026-12-08 | Owner picked Option B - Arena as the base direction | he prefers its energy and structure over Tenang and Rapor
2026-12-08 | Mockup options are single-page HTML files, not FigCraft pages | they can be built with the PC off; FigCraft foundations stay as reference
2026-12-08 | Foundations use Inter, text greys are Tailwind gray-800/600, status colours use darker shades (success-700, warning-700, danger-600) | Figtree not installed in FigCraft; the app palette has no text greys; contrast
2026-12-08 | Mockup tasks are verified by FigCraft's design.audit (no high finding) plus a saved screenshot, not by running code | a mockup has no code path to run
2026-12-08 | Kickoff is provisional: stack recorded, tests and deploy target not decided; the CLAUDE.md rule that agents do not run tests, builds or migrations stays in force | the first milestone is design only; the code questions wait for the first code milestone
2026-12-08 | First milestone is m1-mockup-options: minimal foundations and three student-dashboard directions in FigCraft file "Nic-Quiz New Mockup" | the owner wants several options to choose from before any view is rebuilt
2026-12-08 | Agentic toolkit 0.1.0-dev added (see AGENTS.md) | trial of agentic-coding-master on this repo
2026-12-09 | ARD-1 to ARD-9 written as proposed only; nothing in them is decided until the owner accepts it. The ARD found that a push to main deploys over SSH (.github/workflows/ci.yml) while .agentic.json says deploy_target none | T027
