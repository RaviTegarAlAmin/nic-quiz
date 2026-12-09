# ARD: NIC-Quiz architecture decisions

The nine architecture decisions that the later milestones depend on (T027). Each record says
what the code does today, the options, the recommended option with its reason and cost, what
follows from it, and which audit findings it answers. Every record has the status
**proposed** until the owner accepts or changes it; the owner's decisions of 2026-12-09
(`docs/DECISIONS.md:5-6`) are marked **accepted** in ARD-4, ARD-7 and ARD-9 (rewritten for
containers in T029). Requirement-level detail (limits, messages, file lists) belongs in the
TRD (T028).

## How to read this

- Each sentence is **today** (cited), **must** (requirement), **accepted** (decided by the
  owner), **recommended** (reason and cost) or **open** (question with a recommended answer).
  An open question the owner has settled is marked **answered**.
- Unlabelled lines under **Recommended** and **Consequences** are recommended and hold only if
  the owner accepts the record. A line marked "depends on Q-n" also holds only if the owner
  answers that open question as recommended.
- `A-n` cites `audit/auth.md`, `D-n` `audit/data.md`, `B-n` `audit/backend.md`, `F-n`
  `audit/frontend.md`. Job ids (`S-1`, `T-11`, `AD-9`) and `Q-n` without a file cite
  `PRD.md`. `P16` is the security item in `docs/TASKS.md` (section "Proposed").
- Costs are rough guesses for planning, not measurements.
- Terms used here and not explained in the audits:
  - **Policy**: a Laravel class that answers "may this user do this to this record?"
    (for example `ExamPolicy::update`). Code asks it with `$this->authorize(...)`.
  - **Persistent middleware**: a route check that Livewire runs again on every later action
    request (`/livewire/update`), not only when the page first loads (`auth.md` section 5).
  - **Action class**: one small class per use case (for example "submit an attempt") with one
    public method, called by controllers and Livewire components.
  - **Job**: a unit of work put on the queue and run later by a worker process.
  - **Supervised queue worker**: the `php artisan queue:work` process that runs jobs, kept
    alive by something that restarts it if it stops; in ARD-9 that is Docker's restart
    policy on the `worker` container.
  - **Back-off**: waiting longer before each new try of a failed call, so a busy service can
    recover.
  - **Cron**: the server's timer that starts a command at fixed times, here
    `php artisan schedule:run` every minute. In ARD-9 the `scheduler` container runs
    `php artisan schedule:work`, which does the same without cron.
  - **Image, container, compose**: an image is the app packed with PHP and everything it
    needs, built once; a container is a running copy of an image; `compose.yaml` lists the
    containers that make up the app and starts them together.
  - **FrankenPHP**: a web server with PHP built in (based on Caddy), so one container serves
    HTTP and runs the app. **Octane** keeps the app in memory between requests.
  - **Reverse proxy**: a web server (for example nginx) in front of the app that receives the
    HTTPS traffic and forwards it.
  - **Redis**: an in-memory store, here for cache, sessions and the queue.
  - **CI**: continuous integration, the automatic GitHub Actions runs on each push
    (`.github/workflows/ci.yml`).
  - **Fortify**: Laravel's official login back end without views. It brings login, rate
    limiting, password reset by e-mail, password change and two-factor login.

---

## ARD-1 Authentication: harden the hand-written login, or move to Fortify

**Context**
- **today**: Login is a hand-written controller with two forms, NIS or NIP at `/login` and
  e-mail at `/login/admin` (`routes/web.php:37-41`; `auth.md` section 1). No starter kit is
  installed (`composer.json:11-18`).
- **today**: There is no rate limit or lockout (A-1). Every account starts with `password`
  and is never forced to change it (A-2, A-4). Login allows 16 characters, change allows 24
  (A-3). There is no password reset, and students have no real e-mail (A-8).

**Options**
1. Harden the hand-written controller: Laravel's built-in `RateLimiter`, one password rule,
   a forced first change, and an admin reset action.
2. Move to Fortify and plug the NIS/NIP lookup into it (`Fortify::authenticateUsing`).
3. Install a starter kit (Breeze or similar) that also brings its own views.

**Recommended**: option 1.
- Reason: the controller is small (`AuthController.php:27-120`). What Fortify adds beyond
  that, reset by e-mail, e-mail verification and two-factor login, does not fit students
  without e-mail (A-8). The reset the school needs is "an admin sets a one-time password"
  (Q-2), which is custom code under either option. Option 3 brings views that clash with the
  m3 login page. Option 1 adds no dependency.
- Cost: medium, about the size of `auth.md` section 12, step 4 plus step 6, with tests.
- Throttle on the login identifier plus the IP address, not the IP alone: a whole class logs
  in from one school address. No account lock: the throttle is the lockout, so one student
  cannot lock out another.
- A stored `users.must_change_password` flag (ERD section 3.3) and a middleware force the
  first change (A-2, A-4; depends on Q-3). An admin action sets a one-time password (A-8,
  AD-9, H-3; depends on Q-2; a homeroom teacher action depends on Q-1).
- A-3, A-5 to A-7, A-9, A-10 and A-35 are bug fixes under any option; their rules go into the
  TRD.
- Session during an exam: as PRD Q-10.

**Consequences**
- **must**: Tests for login per role, throttling and the forced change exist before the
  controller changes (ARD-8).
- Login looks up `users.login_id` once the role change lands (ERD section 3.1); until then it
  keeps the `students` and `teachers` lookups. Cost: the login code is touched twice; the
  throttle comes first because A-1 is critical.
- The project owns the login code; a security fix in Fortify does not reach it.
- **open**: Should admins get two-factor login later? Recommended answer: not now; if wanted,
  revisit this record, as Fortify is the cheapest way to add it.

**Answers**: A-1, A-2, A-3, A-4, A-5, A-6, A-7, A-8, A-9, A-10, A-35.

**Status: proposed**

---

## ARD-2 Authorization: one place for "who may do what"

**Context**
- **today**: Role middleware `admin`, `teacher`, `student` runs on page load only
  (`bootstrap/app.php:18-26`). On Livewire action requests it does not run, because the app
  adds nothing to Livewire's persistent list
  (`vendor/livewire/livewire/src/Mechanisms/PersistentMiddleware/PersistentMiddleware.php:16-25`,
  `app/Providers/AppServiceProvider.php:23-28`; A-19).
- **today**: Only one Livewire action calls a policy (`app/Livewire/Exam/EditExam.php:39`).
  No property uses `#[Locked]` (`auth.md` section 5). Teachers reach other teachers' records
  (A-14 to A-18, A-26), students reach other students' attempts (A-11), and admin actions have
  no admin check (A-20 to A-25, P16). Existing policies and a gate are unused or broken (A-32).

**Options**
1. Policies per model plus role middleware made persistent, and every action authorizes
   itself.
2. Only checks inside each action, no persistent middleware.
3. A permissions package (for example `spatie/laravel-permission`) with roles and
   permissions in the database.

**Recommended**: option 1.
- Reason: two layers. The persistent middleware closes most of A-19 to A-25 in one change;
  the per-action check is the safety net when a component is reused elsewhere. Option 3 is
  built for many roles with editable permissions; this app has three fixed roles (ERD section
  3.1) and its real problem is ownership ("this teacher's exam"), which a package does not
  solve.
- Cost: medium, `auth.md` section 12 steps 2 and 3 with their tests.
- One policy per model a user acts on (`Exam`, `ExamAssignment`, `ExamTaker`, `Classroom`,
  `User`; questions through their exam); `admin`, `teacher`, `student` registered with
  `Livewire::addPersistentMiddleware`; every action calls `$this->authorize(...)` first.
- Never take `teacher_id`, `student_id` or `status` from the request (A-17, A-26, B-7, B-12).

**Consequences**
- **must**: A test per route and per Livewire action proves a wrong-role or wrong-owner caller
  gets 403 (`auth.md` section 10; ARD-8).
- **must**: A code review rejects a new action without an `authorize` call.
- The unused gate and `QuestionPolicy` are removed or rewritten (A-32).
- Role checks read `users.role` once ARD-3 lands, which removes the 8-hour role cache (A-29).
  Until then, clear that cache when a role row changes. Cost: small.

**Answers**: A-11, A-13, A-14, A-15, A-16, A-17, A-18, A-19, A-20, A-21, A-22, A-23, A-24,
A-25, A-26, A-27, A-28, A-32, B-7, B-11, B-14, B-25, P16.

**Status: proposed**

---

## ARD-3 Role model

**Context**
- **today**: A person is a `users` row plus one of `students`, `teachers` or `admins`, and
  the role is "whichever row is found first", cached for 8 hours (D-07, A-29, A-31). The
  details, options and migration steps are in `ERD.md` sections 1 to 4.

**Options**: the two in `ERD.md` section 3.2: A, nullable columns on `users`; B, one profile
table per role.

**Recommended**: option A, as `ERD.md` section 3.2 recommends (the owner's direction). Reason
and cost are given there: about 40 files change, and code checks the role whenever it stores a
user id as a student or a teacher.

**Consequences**
- `HasEntity` and `EntityResolver` go, and with them the stale cache and the "wrong user"
  bug (A-29, A-30, B-38, B-41, D-14).
- **must**: The policies of ARD-2 check `users.role` before storing a user id as a student or
  a teacher, because the database cannot (ERD section 3.2, "Database guards").
- **must**: The migration follows the five steps of `ERD.md` section 4, each a separate
  release, with a backup in step 0 and another just before step 4.
- Login uses `users.login_id` (ARD-1).

**Answers**: D-02, D-05, D-07, D-08, D-14, A-29, A-30, A-31, A-34, B-38, B-41.

**Status: proposed**

---

## ARD-4 Where logic lives

**Context**
- **today**: Logic is spread over controllers, 45 Livewire classes, 11 service classes and
  models, with no rule for which goes where; Livewire actions write to the database directly
  (`backend.md` section 1). Starting, saving and submitting an exam exist twice, once per
  attempt page (B-5). The server checks neither the exam window nor the time limit (B-13,
  B-16, A-13). Models read the logged-in user (D-14). Errors are caught and dropped (B-43).

**Options**
1. Keep the current mix and fix bugs in place.
2. Thin controllers and Livewire components that call one action class per use case; read
   queries stay in the existing query services.
3. Move the logic into the models.

**Recommended**: option 2.
- Reason: the exam life cycle is the part that must be right during an exam, and today it
  is written twice (B-5). One action class per step (start attempt, save answer, submit
  attempt, close expired attempts, grade assignment) gives one place to fix and to test, and
  the same class can run from a web request, a queued job or a scheduled command. Option 3
  makes models depend on the request, which is the D-14 bug.
- Cost: a refactor per area, done only after that area has tests (ARD-8).
- A controller or Livewire action validates, authorizes (ARD-2) and calls one action class;
  it does not write to the database. Actions take the user as an argument and never call
  `auth()` (D-14).
- Starting an attempt and saving an answer check the window, status and time limit on the
  server (B-13, B-16, A-13). Exam status changes in one place, from a fixed list (B-12, B-17).
- An action throws on failure; the caller shows the message and calls `report()` (B-43,
  B-50). No `dd()` in application code (B-15).
- **open**: Where do action classes go? Recommended answer: `app/Actions/<Area>/`, for
  example `app/Actions/Attempt/SubmitAttempt.php`. It is a new base folder, so it needs the
  owner's approval (project rules).

**Consequences**
- **accepted** (Q-7, owner 2026-12-09, `docs/DECISIONS.md:6`): only the controller attempt
  page survives; the Livewire attempt page and its route go (B-5, A-11, A-12). This
  overturns the earlier line `docs/DECISIONS.md:28` (the Livewire attempt is live).
- Dead controllers, stub routes and the unused `AddQuestion` component go in the same area
  refactors (B-1 to B-4, A-27).
- A scheduled command closes expired attempts and opens or closes assignments on time
  (B-19, T-9); it needs the `scheduler` container (ARD-9).

**Answers**: B-1, B-2, B-3, B-4, B-5, B-12, B-13, B-15, B-16, B-17, B-19, B-43, D-14, A-12,
A-13, A-27.

**Status: partly accepted** (Q-7, owner 2026-12-09); the rest **proposed**.

---

## ARD-5 Essay scoring: queue, retries, what users see, cost limits

**Context**
- **today**: Grading runs inside the teacher's web request, one OpenAI call per essay
  question (`app/Livewire/Grade/Teacher/TeacherGradeIndex.php:21`,
  `app/Services/Grade/CorrectionService.php:222-243`; B-26). It has no timeout or retry
  (B-28), crashes on an API error (B-27), gives half the points to a blank essay (B-29), can
  give one student another's embedding (B-30), and can run while the exam is open (B-20).
- **today**: A queue is configured but unused (`config/queue.php:16`; B-37). Nothing counts
  calls or tokens (B-36). Grades are visible as soon as they exist (S-11).

**Options**
1. Keep grading in the request; add a timeout, retries and error handling.
2. One queued job per assignment: timeout, retries with back-off, a lock so one assignment is
   graded once at a time, and a state the teacher can see.
3. One job per essay question, grouped in a Laravel job batch.

**Recommended**: option 2.
- Reason: it meets "scoring never blocks the teacher's page, and a failed run says so and
  can be retried" (PRD, Teacher, must) with the least moving parts. Assuming a class of about
  32 students (class size is open, PRD section 6; the figure is from `data.md` D-12, line
  400), one job is a few API calls. Option 3 adds progress per question, which the school
  does not need yet. Option 1 still blocks the page and hits the web server time limit.
- Cost: medium: a job class (the grading action of ARD-4), a queue worker in production
  (ARD-9), and tests with `Http::fake()` (ARD-8).
- The job is unique per assignment (`ShouldBeUnique`), so a second click does not start a
  second run (B-26), and it runs only after the assignment window has closed (B-20).
- The teacher's state ("grading", "failed, retry", "done") is kept in the cache with the lock,
  so the ERD tables do not change; a column on `exam_assignments` would survive a cache clear
  but changes `ERD.md` section 3.3.
- B-27 to B-30 and B-32 are fixed under any option; their rules go into the TRD.
- Depends on Q-6: the student sees "being graded" until the teacher releases results (T-14).
- What the essay score means is a PRD decision (Q-5); this record only stores the AI score.

**Consequences**
- Re-grading uses stored vectors (ARD-6), so it costs API calls only for new or changed
  answers.
- Each run logs one line with the assignment id, the number of API calls and the tokens
  used, no answer text (B-36, B-50). Cost: small.
- **must**: Production runs a supervised queue worker, or grading never happens (ARD-9).
- **open**: What is the spending limit? Recommended answer: a monthly budget on the OpenAI
  project that owns the key, read against the log line above; no limit in the app for now.

**Answers**: B-20, B-26, B-27, B-28, B-29, B-30, B-32, B-36, B-37.

**Status: proposed**

---

## ARD-6 Embedding storage

**Context**
- **today**: Two JSON places exist for vectors, `questions.ref_answer_embed`
  (`database/migrations/2025_07_10_063244_create_questions_table.php:27`) and
  `embeddings.answer_embedding` with `similarity_score`
  (`database/migrations/2025_08_16_042855_create_embeddings_table.php:20-21`). No code reads
  or writes them; every grading run pays for every vector again, and the similarity behind a
  score is lost (D-12, B-31). `embeddings.answer_id` is not unique (D-09).

**Options**
1. Store nothing (today).
2. JSON in the existing columns, with the model name and a unique `answer_id`.
3. Binary columns with packed numbers, about four times smaller than JSON, not readable by
   hand.
4. A vector database or a vector column type in the database.

**Recommended**: option 2, the columns already listed in `ERD.md` section 3.3.
- Reason: the app never searches by vector; it only compares one answer with one reference.
  A vector database is built for searching millions of vectors. At school scale (assumed one
  class of about 32 and a few essays per exam; class size is open, PRD section 6, `data.md`
  line 400) JSON is small enough, and it is already in the schema.
- Cost: small, one write in the grading action, the invalidation rules, and an additive
  migration in g1 (`ERD.md` section 4, `TRD.md` section 3).
- Vectors are stored with their model name; a changed answer drops its vector, a changed
  reference refetches only the reference vector, and a vector from another model counts as
  missing. The exact rules go into the TRD.

**Consequences**
- A score can be explained later, because the similarity behind it is kept (D-12).
- The model name moves to configuration instead of code (B-36).
- **open**: Are stored vectors deleted after some time? Recommended answer: no; they are
  small, and keeping them lets a teacher re-check a disputed score.

**Answers**: D-09 (`embeddings.answer_id`), D-12, B-31, B-36.

**Status: proposed**

---

## ARD-7 Front-end structure

**Context**
- **today**: Five layouts, each with its own head (`frontend.md` section 4). Scripts come
  from the Vite bundle and two CDN hosts, jsDelivr and unpkg, some without a fixed version
  (F-18, F-19). One bundle loads every page's code, including an unused icon set
  (`resources/js/app.js:1-15`; F-20). Alpine is loaded two ways, the copy Livewire ships and
  a jsDelivr copy (`resources/views/exam-attempt/layout.blade.php:17-19`,
  `resources/views/layout/secondary.blade.php:9`; F-19); a third copy sits in dead files
  (F-22). Old components live next to the m2 ones (F-28 to F-30).
- **today**: m2 fixed the target folders (`docs/specs/m2-ui-foundation.md`, "Target
  structure"); m4 in `docs/GOALS.md` is "one layout per context, views grouped by role and
  feature, page scripts loaded per page, unused views and duplicate components gone".

**Options**
1. Stay on Blade, Livewire and Alpine; carry out the m2 target structure in m4.
2. Rewrite the front end as a single-page app (Inertia with Vue or React).
3. Keep the current structure and only remove the CDN scripts.

**Recommended**: option 1.
- Reason: m2 built the B2 components in Blade, and m3, m5 and m6 build on them. Option 2
  throws that work away and changes how every page talks to the server. Option 3 leaves five
  heads to fix every time (F-14 to F-17).
- Cost: m4 itself, after m3. The CDN removal is small and comes earlier (below).
- One layout per context (`student`, `exam`, `auth`, then teacher and admin in m5 and m6),
  all with the same head. One Alpine, the copy Livewire ships, through Vite (F-19, F-22).
- Depends on Q-9: no script or stylesheet from a CDN (F-18); the CDN tags and unused Lucide
  go in m3 for the student and exam pages (F-20). Cost: small.
- **accepted** (Q-7, owner 2026-12-09, `docs/DECISIONS.md:6`): m3 rebuilds the controller
  exam page with Alpine. This overturns `docs/DECISIONS.md:28` (the Livewire attempt is
  live, the controller one is not rebuilt).
- Upgrade Tailwind 4, Vite 7 and Livewire 4 (if released and supported) inside m4, in one
  step (B-54, `backend.md` section 10). Cost: about a day plus a visual check of every page.

**Consequences**
- Follows from Q-7 (accepted): the m3 spec is changed before m3 starts so that it rebuilds
  the controller exam page, not the Livewire one (F-1, `frontend.md` Q-F1).
- Folder moves and the removal of old components follow the m2 "Target structure"
  (F-28 to F-30); the file list goes into the TRD.
- The exam page no longer depends on a CDN being reachable from the school network (F-19).
- Teacher and admin pages keep the old look until m5 and m6 (`frontend.md` section 6).

**Answers**: F-1, F-14, F-15, F-16, F-17, F-18, F-19, F-20, F-21, F-22, F-23, F-28, F-29,
F-30, B-52, B-54.

**Status: partly accepted** (Q-7, owner 2026-12-09); the rest **proposed**.

---

## ARD-8 Tests

**Context**
- **today**: No test covers any business behaviour: not login, roles, the exam life cycle or
  grading (B-51; `backend.md` section 9 table; `auth.md` section 10). Tests run on PHPUnit 12
  with in-memory SQLite (`phpunit.xml:26-27`); factories exist for 14 models but lag the
  schema (D-16). `.agentic.json` switches on only the smoke suite.
- **today**: Agents may run tests inside agent worktrees (`docs/DECISIONS.md`, 2026-12-08).

**Options**
1. Feature tests (Laravel HTTP and Livewire test helpers) per area, written before that area
   is refactored, plus unit tests for pure logic; OpenAI faked with `Http::fake()`.
2. Browser tests (Dusk or Playwright) for the main flows.
3. Keep tests for the UI components only and test by hand.

**Recommended**: option 1.
- Reason: the risks are on the server: who may call what, when an attempt opens and closes,
  how a score is computed. Feature tests reach all of that without a browser, run in seconds
  on SQLite, and fit the rule that nothing listens on a port (`.agentic/core/workflow.md`
  section 5). Option 2 needs a running server and is slow; option 3 is how the bugs in the
  audits went unnoticed.
- Cost: part of each milestone; the first set before the auth work is about a medium task.
- **must**: before an area is refactored, it has tests of its current correct behaviour and
  of the fixed bug: auth (`auth.md` section 10), the exam life cycle and grading (PRD section
  6; B-27, B-29, B-30), and the step 0 tests of `ERD.md` section 4 for the role change.
- **recommended** suites in `.agentic.json`: smoke stays on; switch on `integration` and
  `unit` from the auth milestone; `regression` means every bug fix adds its test.

**Consequences**
- Factories are completed first, because the tests need them (D-16).
- Production runs MySQL in a container (ARD-9, accepted), and tests on SQLite miss where
  keys and indexes behave differently (D-10). **recommended**: CI runs the whole suite on a
  MySQL 8 service as well, from o1 (ARD-9, deploy step 1); agents keep SQLite in their
  worktrees (`CLAUDE.md`). Cost: a few CI minutes per push.

**Answers**: B-51, D-16, A-11, A-14, A-19, A-1 (each through the tests that must exist first).

**Status: proposed**

---

## ARD-9 Deployment and configuration

**Context**
- **today**: `.github/workflows/ci.yml` deploys on every push to `main` over SSH
  (`ci.yml:3-5`, `:16-23`). On the server it runs `php artisan down`, `git pull`,
  `composer install --no-dev --no-scripts`, `migrate --force`, `npm install`,
  `npm run build`, `optimize`, `up` and `queue:restart` (`ci.yml:26-43`). It runs no tests
  and takes no backup before migrating. `.agentic.json` says `deploy_target: none`.
- **today**: `--no-scripts` (`ci.yml:32`) means the `ide-helper` scripts of B-47 do not run
  there; `package:discover` runs on its own (`ci.yml:34`).
- **today**: `.env.example` lacks the OpenAI key (B-46), sets debug on (B-48), uses the
  database for cache, queue and sessions (B-49), and sets `APP_TIMEZONE=UTC`
  (`.env.example:5`; `backend.md` section 7). The repo says nothing about the server's PHP
  version, database engine, queue worker, scheduler, HTTPS or backups.

- **today**: Redis is half set up: `predis/predis` is installed (`composer.json:17`, v3.8.0
  in `composer.lock:3338-3339`), but the Redis client defaults to `phpredis`
  (`config/database.php:146`, `.env.example:46`), so the installed package is never used
  (B-49). Maintenance mode is kept in a file (`.env.example:12`), logs go to files
  (`.env.example:19`), and `bootstrap/app.php` trusts no proxy; the health route `/up`
  exists (`bootstrap/app.php:15`). The only uploads are the admin's student and teacher
  imports, held in Livewire's temporary folder under `storage/app`
  (`app/Livewire/Admin/Student/Upload.php:14`, `app/Livewire/Admin/Teacher/Upload.php:14`).
- **today**: No `Dockerfile` or compose file exists. Tests run on in-memory SQLite only
  (ARD-8).

**Accepted** (owner, 2026-12-09, `docs/DECISIONS.md:5-6`; recorded, not re-argued):
- **accepted**: The project runs in Docker so it can move to any server: one `Dockerfile`
  and one `compose.yaml` in the repo; the database, Redis and the rest run as containers.
- **accepted**: The app container is FrankenPHP: one process that serves HTTP and runs PHP.
  Laravel Octane stays possible later and is not turned on now.
- **accepted**: Redis is used for cache, sessions and the queue. This answers Q-D5 (below).
- **accepted**: The live exam page is the controller page with Alpine.js (PRD Q-7, answered
  as recommended; ARD-4 and ARD-7).

**Options** (only for how a release reaches the server; the rest is accepted above):
1. Keep the SSH deploy of today, but run `docker compose build` on the server after
   `git pull`.
2. Build the image in CI, test it there, push it to a registry with the commit as its tag;
   the deploy step on the server only pulls that tag, backs up, migrates and swaps
   containers.
3. A managed platform (Laravel Cloud, Forge with Docker). A cost and hosting decision for
   the owner; out of reach of the accepted "move to any server".

**Recommended**: option 2, with the parts below.
- Reason: the server then needs only Docker; it never runs Composer or npm, so a release
  cannot fail half-way through a build, and the image that passed the tests is the one that
  runs. Option 1 keeps today's gaps: the build and the tests happen on the live server, and a
  failed build leaves the site down.
- Cost: medium: a `Dockerfile`, a `compose.yaml`, a rewritten `ci.yml`, a registry, Docker on
  the server, and moving today's database into the MySQL container once. This is milestone
  o1; no Dockerfile or compose file is written in d1.

*Compared with today's deploy* (`ci.yml:26-43`):

| | Today: SSH, `git pull` on the server | Recommended: image built in CI |
|---|---|---|
| Tests | none | full suite in CI, also on MySQL 8, before the image is pushed |
| Build | Composer and npm on the live server, during `down` | once in CI; the server only pulls |
| Backup | none | `mysqldump` before every `migrate` |
| Roll back | `git` by hand, rebuild on the server | start the previous image tag; the database comes back only from the backup |
| Server needs | PHP, Composer, Node, a worker and cron set up by hand | Docker and one env file |

**Recommended: services in `compose.yaml`**
- `app`: the FrankenPHP image, PHP 8.4 (Q-D1), serves HTTP. Health check: `GET /up`
  (`bootstrap/app.php:15`).
- `worker`: the same image, command `php artisan queue:work redis --max-time=3600`. Docker's
  restart policy (`unless-stopped`) replaces Supervisor: a worker that stops is started
  again, and `--max-time` recycles it hourly. A new image means a new worker container, so
  `queue:restart` (`ci.yml:43`) is no longer needed. Needed by ARD-5.
- `scheduler`: the same image, command `php artisan schedule:work`; exactly one of it. It
  replaces cron. Needed by ARD-4 (opening and closing assignments on time).
- `mysql`: MySQL 8 (the accepted "database as a container"; 8 is recommended, Q-D1), health
  check `mysqladmin ping`. Its port is not published to the outside.
- `redis`: Redis 7 with append-only persistence on, health check `redis-cli ping`. Not
  published to the outside.
- `app`, `worker` and `scheduler` wait for `mysql` and `redis` to be healthy
  (`depends_on: condition: service_healthy`).
- Volumes: `mysql-data`, `redis-data`, `storage` for `storage/app` (the import uploads
  above, and anything stored later), and, in the own-certificates case only (Q-D8), one for
  FrankenPHP's Caddy data so a restart keeps its certificates. Logs go to standard error
  (`LOG_CHANNEL=stderr`), so `docker compose logs` shows them and no log volume fills up.
- Cost: small once the image exists; three containers from one image cost no extra build.

**Recommended: what is in the image and what comes from outside**
- Baked in: the code; `composer install --no-dev --optimize-autoloader --no-scripts`, then
  `php artisan package:discover`, because the `ide-helper` scripts fail without dev packages
  (B-47); assets built by `npm ci && npm run build` in a separate Node build stage (Node is
  not in the final image); the PHP extensions the app needs, including `pdo_mysql`,
  `redis` and `pcntl` (the queue worker needs `pcntl` to enforce `--timeout` and to stop
  cleanly on SIGTERM when a deploy replaces it); OPcache on.
- From the environment: everything in `.env.example`, with `APP_KEY`, database and Redis
  passwords and `OPEN_AI_API_KEY` among them (B-46). `php artisan optimize` runs when the
  container starts, not at build time, because the cached config must hold the server's
  values.
- Secrets: one `.env` file on the server next to `compose.yaml`, readable only by root (mode
  600), passed in with `env_file:`. Never in the image, the repo or a CI log. CI holds only
  the registry and SSH secrets. Cost: that file must be backed up with the database; losing
  `APP_KEY` logs everyone out and makes encrypted values unreadable. Docker secrets (one
  file per secret) are safer against `docker inspect` but need code to read files; not now.

**Recommended: Redis client**: phpredis, the PHP extension, built into the image; remove
`predis/predis` (B-49, B-52).
- Reason: the config already selects phpredis (`config/database.php:146`,
  `.env.example:46`), so no config changes; the extension is faster than the PHP library;
  and the image is ours, so installing an extension is one line. Predis only helps where
  extensions cannot be installed, which is not this case.
- Cost: one extension in the `Dockerfile`; removing a Composer package needs the owner's
  approval (project rules).

**Recommended: HTTPS, and does nginx need to be inside Docker?**
- In plain words: **no**. FrankenPHP is itself a web server (it is built on Caddy). It
  serves the pages, runs PHP, and gets and renews its own HTTPS certificates. No nginx
  container is added in any case.
- If the server hosts only this app: FrankenPHP listens on ports 80 and 443 and handles the
  certificates itself (`SERVER_NAME` set to the domain, its certificate data on a volume so
  a restart does not request new ones). Nothing else runs in front of it.
- If the server already hosts other sites behind its own nginx (or another proxy): keep that
  nginx on the host as it is, add one site that forwards this domain to the app container,
  whose port is published on `127.0.0.1` only. That nginx keeps the certificates; FrankenPHP
  serves plain HTTP behind it. Laravel must then trust that proxy (`trustProxies` in
  `bootstrap/app.php`, absent today) so it sees HTTPS, builds `https://` links and sends the
  `secure` session cookie. Cost: one nginx site and one line of code.
- Which case applies is Q-D8.

**Recommended: sessions, deploys and exams**
- Sessions live in Redis, not in the app container, so replacing the app container on a
  deploy keeps every student logged in. Redis keeps them across its own restart because of
  append-only persistence on `redis-data`. Cost: Redis memory; a school's sessions are small.
- The switch from the database store to Redis (`.env.example:31`, `:39`, `:41`) logs every
  user out once and drops the cache; it happens with no exam open. Today nothing is queued
  (B-37), so the queue moves without loss.
- Maintenance mode moves to the cache: `APP_MAINTENANCE_DRIVER=cache` and
  `APP_MAINTENANCE_STORE=redis`, both needed, because the store is read only when the driver
  is `cache` (`config/app.php:122-123`); so `php artisan down` reaches every container and survives a container swap; the file
  driver (`.env.example:12`) would not.
- **must**: No deploy runs while an exam is open; `php artisan down` (`ci.yml:28`) takes the
  exam page away from every student sitting it. A container swap takes seconds, but a
  student's save in those seconds fails, and a migration may need `down` for longer. The
  deploy step asks the owner to confirm no assignment is open; a command that refuses when
  one is open is recommended once e1 has fixed the assignment states (R-14).
- APP_KEY and `SESSION_LIFETIME` stay the same across deploys; an exam longer than the
  session is PRD Q-10.

**Recommended: the deploy, step by step**
1. CI on every push: build the image, run the tests on SQLite and on a MySQL 8 service
   (several findings depend on MySQL behaviour, D-10), run `composer audit` and
   `npm audit --omit=dev`, push the image tagged with the commit.
2. Deploy, on `main` only, after the owner approves it (a GitHub environment with a required
   reviewer): over SSH, pull the tag; take a `mysqldump` backup and check that it is not
   empty; run `php artisan migrate --force` in a one-off container from the new image; then
   `docker compose up -d`, which replaces `app`, `worker` and `scheduler`.
3. Roll back: start the previous tag with `docker compose up -d`. An image cannot undo a
   migration, so migrations stay additive (`ERD.md` section 4); a broken migration is undone
   by restoring the backup taken in step 2.
- Cost: medium, as above. The SSH secrets of today stay; the server no longer needs PHP,
  Composer or Node.

**Recommended: backups**
- Daily `mysqldump` from the `mysql` container, kept 30 days, written outside the
  `mysql-data` volume and copied off the server (where is Q-D3); one more before every
  `migrate` (step 2 above). A copy of the server's `.env` is kept with them.
- A restore test: load a backup into a throwaway MySQL container and run the app's checks
  against it, before the role migration (ERD section 4, step 4) and then once a term.
- Cost: small: one scheduled command or host timer, disk space, and an hour per restore test.

**Recommended: local and test use**
- Development uses the same `compose.yaml` plus a development file (`compose.dev.yaml`,
  started with `-f compose.yaml -f compose.dev.yaml`) that mounts the source and runs Vite.
  It is not named `compose.override.yaml`, which Docker would load on the server too.
- `laravel/sail` (`composer.json:26`) is not used; the project's own compose file replaces it
  (B-52; removing it needs the owner's approval).
- Tests run on real MySQL 8 in CI (step 1). Agents keep in-memory SQLite in their worktrees,
  as project rules forbid them any real database (`CLAUDE.md`).

**Recommended later, not now: Octane**
- FrankenPHP without Octane starts each request fresh, like PHP-FPM today. Octane keeps the
  app in memory between requests and is faster, but only safe when no request's data stays
  behind for the next one.
- Before it is turned on: no static properties or singletons that hold a user, request or
  per-run data (the grading service keeps state between runs today, B-32; R-24 removes it);
  no runtime changes to `config()`; every package used is Octane-safe; the full test suite
  passes under Octane; and the load test of R-43 shows it is needed.
- Cost: none now; the decision is reversible by one setting.

**Consequences**
- **must**: Every deploy and every production migration stays an owner approval gate
  (`.agentic/core/workflow.md` section 6); agents only prepare the configuration.
- `.env.example` gains every key the app reads, with safe production values and no secret
  (B-46, B-48), including the Redis and maintenance settings above.
- Moving today's database into the `mysql` container is a one-time dump and restore, done
  with no exam open, after a tested backup, as an owner approval gate.
- Until o1 ships, a push to `main` still deploys over SSH with `git pull` (`ci.yml:3-43`).

**Open questions** (each with a recommended answer):
- **open** Q-D1: Which PHP version, and which database engine runs today? The target engine
  is MySQL in a container (accepted). Recommended answer: PHP 8.4, fixed by the image's
  FrankenPHP tag, `^8.4` in `composer.json`; MySQL 8 (`backend.md` section 10, `data.md`
  Q-1). If today's database is not MySQL 8, the move needs a converted dump.
- **open** Q-D2: Does anything run on the server today that the move must keep (a queue
  worker, cron entries, other scripts)? `ci.yml:43` restarts workers, which suggests one
  exists. Recommended answer: list them before o1; in the target they are the `worker` and
  `scheduler` containers.
- **open** Q-D3: Are database backups taken today, has one been restored, and where do the
  copies go off the server? Recommended answer: as "backups" above; the off-server place is
  the owner's choice (another server or cloud storage).
- **open** Q-D4: Which time zone do teachers enter times in? Recommended answer:
  `APP_TIMEZONE=Asia/Jakarta`, the same in `app`, `worker` and `scheduler`, tested with a
  07:30 WIB exam (`backend.md` section 7).
- **answered** Q-D5: Is Redis planned? Yes (owner, 2026-12-09): cache, sessions and queue run
  on Redis. **recommended**: client phpredis, `predis/predis` removed with the owner's
  approval (above). The README's Redis line
  (B-55) becomes true.
- **open** Q-D6: Should `.agentic.json` record the deploy target? Recommended answer: yes:
  "ssh-github-actions" now, so agents know a push to `main` deploys; "docker-compose" when o1
  ships.
- **open** Q-D7: How large is the server (CPU, memory, disk)? Recommended answer: at least 2
  CPUs, 4 GB memory and 40 GB disk for one class at a time (R-43); MySQL takes most of the
  memory.
- **open** Q-D8: Does the server host other sites, and does it already run nginx or another
  proxy? Recommended answer: if yes, keep it in front (above); if no, FrankenPHP takes ports
  80 and 443.
- **open** Q-D9: Which domain name, and who controls its DNS? Recommended answer: the
  school's subdomain pointed at the server before o1's first deploy, as both HTTPS cases
  need it.
- **open** Q-D10: Which image registry? Recommended answer: GitHub Container Registry,
  private, next to the repo; no new account.

**Answers**: B-37, B-46, B-47, B-48, B-49, B-52, B-55; `data.md` Q-1 (production engine).

**Status: partly accepted** (the four **accepted** lines above, owner 2026-12-09); the rest
**proposed**.

---

## Open: differences found while writing this

- **open**: The audits do not cite `ci.yml`. `backend.md` section 4 says the repo has no
  deploy configuration that would start a queue worker; that stays true, as the workflow only
  restarts workers (`ci.yml:43`). B-47 says `composer install --no-dev` fails at the
  `ide-helper` step; today's deploy avoids it with `--no-scripts` (`ci.yml:32`), so B-47 is a
  risk for any other install. Recommended answer: keep both findings; the TRD cites ARD-9 for
  the deploy facts.
- **open**: ARD-5 keeps the grading state in the cache so that `ERD.md` section 3.3 does not
  change. If the owner prefers a column, `exam_assignments` in `ERD.md` section 3.3 and
  `erd.html` gain `grading_status`. Recommended answer: the cache.
