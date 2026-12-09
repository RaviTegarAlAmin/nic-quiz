# d1-product-docs: what NIC-Quiz is, what is wrong with it, and what it should become

## Goal
The owner can read five documents in `docs/product/` and know what the app does today, what
must be fixed, refactored or added, and in which order. Later milestones (m3 onwards, auth,
schema) are planned from these documents. No application code changes in this milestone.

## Documents
| File | Answers | Length |
|---|---|---|
| `audit/auth.md`, `audit/data.md`, `audit/backend.md`, `audit/frontend.md` | What is in the repo today and what is wrong with it | as long as the findings need |
| `PRD.md` | Who uses the app, what each role must be able to do, what is missing, what is out of scope | at most 4 pages |
| `ERD.md` and `erd.html` | Tables and relations today, the target model, and the path from one to the other | at most 4 pages, plus the HTML page |
| `ARD.md` | The architecture decisions, each with options, the recommended one and its cost | one short record per decision |
| `TRD.md` | The technical requirements that follow, and the roadmap of milestones | at most 5 pages |
| `README.md` | Reading order and a ten-line summary of all of it | half a page |

## Rules for every document
1. English, plain words, short sentences. The owner reads these to decide; a term is explained
   the first time it is used.
2. Evidence comes from reading the code: models, migrations, routes, controllers, Livewire
   classes, middleware, policies, views, tests, config. Every finding names `file:line`.
   No database query, no `.env`, no Boost database tool, no running the app.
3. A statement is one of: **today** (cited), **must** (requirement), **recommended** (with the
   reason and the cost), or **open** (a question for the owner, with a recommended answer).
   Never mix them in one sentence, and never present a guess as a fact.
4. Each finding has a severity: **critical** (security or data loss), **major** (wrong or
   fragile behaviour), **minor** (cleanliness).
5. Later documents refer to earlier ones by heading instead of repeating them.
6. `README.md` in the repo root is out of date (Laravel 11, PHP 8.3): listed as a finding, not
   rewritten here.

## What the audit must cover (T024, four parallel parts)
- **auth.md**: login for each role (NIS, NIP, e-mail), session handling, password rules and
  storage, throttling and lockout, password reset, logout, remember-me, every route and every
  Livewire action checked for who may call it (middleware, policy, gate, or nothing), mass
  assignment, file uploads, CSRF exceptions. Include the known gap in the admin classroom
  Livewire actions (P16 in `docs/TASKS.md`). A table of every route with its guard.
- **data.md**: every table with columns, keys, indexes and foreign keys as the migrations leave
  them; every model relation; where the two disagree; duplicated columns (for example `name`
  on `users` and on the role tables); missing unique rules (`nis`, `nip`); missing indexes
  and foreign keys; soft deletes; how embeddings are stored.
- **backend.md**: where the logic lives (controllers, Livewire classes, models, services),
  the exam life cycle from creation to grading, essay scoring through the OpenAI embeddings
  call (synchronous today), queues, caching, error handling, configuration, logging, test
  coverage per area, dependencies that are unused or out of date.
- **frontend.md**: the state after m2 only where it differs from `docs/specs/m2-ui-foundation.md`
  and `docs/specs/m3-student-pages.md` (do not repeat them): teacher and admin pages, duplicate
  components, layouts, script loading, the old controller-based exam attempt, accessibility.

## PRD (T025)
Roles (student, teacher, homeroom teacher if the code has one, admin) and, per role, the jobs
they do, written as "A teacher can ...". For each job: works today, works with defects (cite the
audit), or missing. Then: the features the owner should decide on (open questions with a
recommended answer), what is out of scope, and how success is checked. School context: SMP,
grades 7 to 9.

## ERD (T026)
- `ERD.md`: the current model, its problems (from `audit/data.md`), the target model, and a
  migration path in safe steps (add, copy, switch, drop) with what each step risks.
- Owner's direction: roles are **not** separate entities. The target has one `users` table
  with a `role` column and one login identifier rule. Show how the role-only fields (`nis`,
  `nip`, class membership, and whatever else the role tables hold) are stored: compare
  "nullable columns on `users`" with "one profile table per role, without the duplicated
  fields", recommend one, and say what changes in the code for each.
- `erd.html`: one small self-contained page (no network request, no build step, opens from the
  file system) with two views, **Today** and **Target**. Each view shows the tables as boxes
  with their columns, primary and foreign keys marked, and the relations as lines with their
  cardinality. Selecting a table or a relation shows one or two plain sentences ("A classroom
  has many students; a student is in exactly one classroom per period"). Tables that change
  between the views are marked. Uses the B2 Tinta colours from `resources/css/tokens.css`.
  Checked with `html-shot` at 1440 and 390 (no overflow or load warning); screenshots
  `docs/product/erd-today.png` and `docs/product/erd-target.png`.

## ARD (T027)
One record per decision: context, options, recommendation, consequences, status `proposed`.
At least:
1. Authentication: harden the hand-written controller, or move to Laravel Fortify. Covers
   throttling, lockout, password reset for users without e-mail (students), password rules,
   session lifetime during an exam.
2. Authorization: one place for "who may do what" (policies and middleware), and the rule that
   every Livewire action checks it.
3. Role model (points to the ERD).
4. Where logic lives: thin controllers and Livewire classes, actions or services.
5. Essay scoring: queue, retries, what the student sees while it runs, cost limits.
6. Embedding storage.
7. Front-end structure (points to m4 in `docs/GOALS.md`).
8. Tests: which suites, what must be covered before a refactor starts.
9. Deployment and configuration, as far as the repo shows; the rest is an open question.

## TRD (T028)
Requirements numbered `R-1`, `R-2`, ... each with: the PRD job or audit finding it comes from,
the ARD decision it relies on, and how it is verified. Non-functional requirements (security,
performance for a class sitting an exam at once, accessibility, backups). Then the roadmap:
milestones in order, each with its goal, its "done when", what it depends on, and a rough size.
The roadmap places m3-student-pages, the auth and authorization work (with P16), the role and
schema change, essay-scoring queue, m4 to m6. T028 also writes `docs/product/README.md` and
adds the roadmap's milestones to `docs/GOALS.md` as `planned`.

## ARD-9, second round (T029)
Owner's decisions on 2026-12-09, to be recorded as **accepted**, not re-argued:
- The project runs in Docker so it can move to any server: one `Dockerfile` and one
  `compose.yaml` in the repo; database, Redis and the rest run as containers.
- The app container is FrankenPHP (it serves HTTP and runs PHP; Laravel Octane stays possible
  later and is not turned on now).
- Redis is used (cache, sessions, queue). This overturns the recommended answer of Q-D5:
  `predis/predis` stays or is replaced by phpredis, say which and why.
- The live exam page is the controller page with Alpine.js (PRD Q-7 answered as recommended);
  update the places in the ARD that still call it open.

ARD-9 must then cover, each as **recommended** with reason and cost, or **open** with a
recommended answer:
- services: app, queue worker, scheduler (same image), MySQL 8, Redis; volumes; health checks;
  what is baked into the image (Composer without dev, built assets) and what comes from the
  environment; how secrets reach the containers; `storage/` and uploads.
- HTTPS: FrankenPHP's own certificates when the server hosts only this app, or the server's
  existing reverse proxy in front of the container when it hosts other sites. The owner's
  question "does nginx need to be inside Docker?" is answered in plain words.
- sessions during a deploy and during an exam (Redis keeps them when the app container is
  replaced); `php artisan down` and the exam window.
- deploy: build the image in CI, run the tests against MySQL in CI, back up before `migrate`,
  roll back by image tag. Compare with the SSH `git pull` deploy of today.
- backups of the MySQL volume and a restore test.
- local and test use: the same compose file with an override for development; tests on real
  MySQL (several audit findings depend on MySQL behaviour).
- Octane: what would have to be true in the code before it is turned on (state kept between
  requests), as a later option only.
- what is unknown from the repo (server size, other sites on the server, domain) stays **open**.
No Dockerfile or compose file is written in this task; that is milestone o1.

## Out of scope
Any change to application code, migrations, tests or configuration. Rewriting the root README.

## Checks
- Every `file:line` in a sample of twenty findings per audit file points at what the finding says.
- No document contradicts another; where the reviewer finds one, it is fixed in both.
- `erd.html` matches `ERD.md` table for table.

### T024 parts
- A: `docs/product/audit/auth.md`
- B: `docs/product/audit/data.md`
- C: `docs/product/audit/backend.md`

`docs/product/audit/frontend.md` is written by a fourth engineer after A to C return (at most
three run at once).
