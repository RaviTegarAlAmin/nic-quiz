# ARD: NIC-Quiz architecture decisions

The nine architecture decisions that the later milestones depend on (T027). Each record says
what the code does today, the options, the recommended option with its reason and cost, what
follows from it, and which audit findings it answers. Every record has the status
**proposed** until the owner accepts or changes it. Requirement-level detail (limits,
messages, file lists) belongs in the TRD (T028).

## How to read this

- Each sentence is **today** (cited), **must** (requirement), **recommended** (reason and
  cost) or **open** (question with a recommended answer).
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
    alive by a process manager (for example Supervisor) that restarts it if it stops.
  - **Back-off**: waiting longer before each new try of a failed call, so a busy service can
    recover.
  - **Cron**: the server's timer that starts a command at fixed times, here
    `php artisan schedule:run` every minute.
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
- Depends on Q-7: only the controller attempt page survives; the Livewire attempt page and
  its route go (B-5, A-11, A-12). This would overturn the owner's decision in
  `docs/DECISIONS.md:24` (the Livewire attempt is live, the controller one is not rebuilt).
- Dead controllers, stub routes and the unused `AddQuestion` component go in the same area
  refactors (B-1 to B-4, A-27).
- A scheduled command closes expired attempts and opens or closes assignments on time
  (B-19, T-9); it needs the scheduler on the server (ARD-9).

**Answers**: B-1, B-2, B-3, B-4, B-5, B-12, B-13, B-15, B-16, B-17, B-19, B-43, D-14, A-12,
A-13, A-27.

**Status: proposed**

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
- Depends on Q-7: m3 rebuilds the controller exam page with Alpine. This would overturn
  `docs/DECISIONS.md:24` (the Livewire attempt is live, the controller one is not rebuilt).
- Upgrade Tailwind 4, Vite 7 and Livewire 4 (if released and supported) inside m4, in one
  step (B-54, `backend.md` section 10). Cost: about a day plus a visual check of every page.

**Consequences**
- Depends on Q-7: the m3 spec is changed before m3 starts so that it rebuilds the controller
  exam page, not the Livewire one (F-1, `frontend.md` Q-F1).
- Folder moves and the removal of old components follow the m2 "Target structure"
  (F-28 to F-30); the file list goes into the TRD.
- The exam page no longer depends on a CDN being reachable from the school network (F-19).
- Teacher and admin pages keep the old look until m5 and m6 (`frontend.md` section 6).

**Answers**: F-1, F-14, F-15, F-16, F-17, F-18, F-19, F-20, F-21, F-22, F-23, F-28, F-29,
F-30, B-52, B-54.

**Status: proposed**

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
- **open**: If production runs MySQL (open, Q-D1), tests on SQLite miss where keys and
  indexes behave differently (D-10). Recommended answer: add one CI test run on MySQL when
  the schema milestone starts, for the migration and key tests only.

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

**Options**
1. Keep the SSH deploy and add the missing safety: tests before deploy, a backup before
   migrate, `npm ci`, and a written list of what the server must run.
2. Build in CI (Composer and assets) and copy the result to the server, so the server only
   switches to the new release.
3. Move to a managed platform (Laravel Forge or Laravel Cloud).

**Recommended**: option 1 now, option 2 when a deploy has failed half-way once.
- Reason: option 1 changes the least and closes the real gaps: untested code reaches
  production, and a migration runs with no backup (`ERD.md` section 4 needs a backup in step
  0 and another just before step 4). Option 3 is a cost and hosting decision for the owner.
- Cost: small: a test job that the deploy job needs, one backup command, a server checklist.
- **must** on the server: a supervised queue worker (ARD-5), the scheduler run every minute
  by cron (ARD-4), debug off, secure cookies on HTTPS and the OpenAI key set (B-46, B-48,
  `auth.md` section 3). The checklist itself goes into the TRD.
- **must**: No deploy runs while an exam is open; `php artisan down` (`ci.yml:28`) takes the
  exam page away from every student sitting it.

**Consequences**
- **must**: Every deploy and every production migration stays an owner approval gate
  (`.agentic/core/workflow.md` section 6); agents only prepare the configuration.
- `.env.example` gains every key the app reads, with safe defaults (B-46, B-48).

**Open questions** (each with a recommended answer):
- **open** Q-D1: Which PHP version and database engine run in production? Recommended answer:
  PHP 8.4 and MySQL 8; require `^8.4` in `composer.json` (`backend.md` section 10, `data.md`
  Q-1).
- **open** Q-D2: Do a queue worker and a scheduler cron run on the server today? `ci.yml:43`
  restarts workers, which suggests one exists. Recommended answer: confirm, and write both
  down in the server checklist.
- **open** Q-D3: Are database backups taken, and has one been restored? Recommended answer:
  a daily backup kept 30 days, plus one taken by the deploy before `migrate`; restore one on
  a copy before the role migration (ERD section 4, step 4).
- **open** Q-D4: Which time zone do teachers enter times in? Recommended answer:
  `APP_TIMEZONE=Asia/Jakarta`, tested with a 07:30 WIB exam (`backend.md` section 7).
- **open** Q-D5: Is Redis planned? Recommended answer: no; the database store is enough for
  one school. Remove `predis/predis` and fix the README (B-49, B-52, B-55).
- **open** Q-D6: Should `.agentic.json` record the deploy target? Recommended answer: yes,
  as "ssh-github-actions", so agents know a push to `main` deploys.

**Answers**: B-37, B-46, B-47, B-48, B-49, B-52, B-55; `data.md` Q-1 (production engine).

**Status: proposed**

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
