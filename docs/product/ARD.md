# ARD: NIC-Quiz architecture decisions

The nine architecture decisions that the later milestones depend on (T027). Each record says
what the code does today, the options, the recommended option with its reason and cost, what
follows from it, and which audit findings it answers. Every record has the status
**proposed** until the owner accepts or changes it.

## How to read this

- Each sentence is **today** (cited), **must** (requirement), **recommended** (reason and
  cost) or **open** (question with a recommended answer).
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
    public method. Controllers and Livewire components call it instead of writing to the
    database themselves.
  - **Job**: a unit of work put on the queue and run later by a worker process.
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
  (A-3). There is no password reset, and students have no real e-mail (A-8). Sessions last
  120 minutes of inactivity (`config/session.php:35`).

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
- **recommended** details:
  - Throttle on the login identifier plus the IP address, for example 5 tries per minute.
    Not on the IP address alone: a whole class logs in from one school network address.
  - One password rule for login and change: at least 8 characters, at most 72, because bcrypt
    reads only the first 72 bytes (A-3, A-9).
  - `users.must_change_password` (ERD section 3.3) and a middleware that sends the user to the
    change-password page until it is done (A-4). Random first passwords replace `password`
    (A-2, Q-3).
  - An admin action, and a homeroom teacher action if Q-1 is yes, that sets a one-time
    password and sets `must_change_password` (A-8, AD-9, H-3, Q-2).
  - Changing a password logs out the user's other sessions (A-10). Laravel's
    `Auth::logoutOtherDevices` does this.
  - One error message for "unknown user" and "wrong password" (A-5). A missing user row is a
    failed login, not a crash (A-6). Login pages sit behind the `guest` middleware (A-7). The
    stored `must_change_password` flag replaces the bcrypt check on every profile view (A-35).
  - Session during an exam: keep 120 minutes; every autosave is a normal request and extends
    it; a logged-out student sees "your answers are saved" (Q-10). This record does not add
    anything beyond PRD Q-10.

**Consequences**
- **must**: Tests for login per role, throttling and the forced change exist before the
  controller changes (ARD-8).
- **recommended**: Login looks up the one column `users.login_id` once the role change lands
  (ERD section 3.1). Until then it keeps the `students` and `teachers` lookups. Cost: the
  login code is touched twice; doing the throttle first is worth it because A-1 is critical.
- The project owns the login code; a security fix in Fortify does not reach it.
- **open**: Should admins get two-factor login later? Recommended answer: not now. If it is
  wanted, revisit this record; Fortify is the cheapest way to add it.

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
- **recommended** rules:
  - "Who may do what" lives in policies, one per model that a user acts on: `Exam` (questions
    are checked through their exam), `ExamAssignment`, `ExamTaker`, `Classroom`, `User`.
    Admin-only areas use one `admin` ability.
  - Register `admin`, `teacher` and `student` as persistent Livewire middleware
    (`Livewire::addPersistentMiddleware`).
  - Every Livewire action and controller method that reads or changes a record calls
    `$this->authorize(...)` first. IDs held in public properties are `#[Locked]` or
    model-typed.
  - Never take `teacher_id`, `student_id` or `status` from the request; take the user from
    the session and the status from a fixed list (A-17, A-26, B-7, B-12).

**Consequences**
- **must**: A test per route and per Livewire action proves a wrong-role or wrong-owner caller
  gets 403 (`auth.md` section 10; ARD-8).
- **must**: A code review rejects a new action without an `authorize` call.
- The unused gate and `QuestionPolicy` are removed or rewritten (A-32).
- **recommended**: Role checks read `users.role` once ARD-3 lands, which removes the 8-hour
  role cache (A-29). Until then, clear that cache when a role row changes. Cost: small.

**Answers**: A-11, A-12, A-13, A-14, A-15, A-16, A-17, A-18, A-19, A-20, A-21, A-22, A-23,
A-24, A-25, A-26, A-27, A-28, A-32, B-7, B-11, B-14, B-25, P16.

**Status: proposed**

---

## ARD-3 Role model

**Context**
- **today**: A person is a `users` row plus one of `students`, `teachers` or `admins`, and
  the role is "whichever row is found first", cached for 8 hours (D-07, A-29, A-31). The
  details, the options and the migration steps are in `ERD.md` sections 1 to 4 and are not
  repeated here.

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
  release, with a backup before step 4.
- Login uses `users.login_id` (ARD-1).

**Answers**: D-02, D-05, D-07, D-08, D-14, A-29, A-30, A-31, A-34, B-38, B-41.

**Status: proposed**

---

## ARD-4 Where logic lives

**Context**
- **today**: Logic is spread over controllers, 45 Livewire classes, 11 service classes and
  models, with no rule for which goes where; Livewire actions write to the database directly
  (`backend.md` section 1). Starting, saving and submitting an exam exist twice, once per
  attempt page (B-5). Models read the logged-in user (D-14). Errors are caught and dropped
  (B-43).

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
- **recommended** rules:
  - A controller or Livewire action does three things: validate, authorize (ARD-2), call one
    action class. It does not write to the database itself.
  - Action classes take the user and ids as arguments; models and actions never call
    `auth()` (D-14).
  - An action throws on failure. The caller shows the message and calls `report()`, so the
    error reaches the log (B-43, B-50). No `dd()` in application code (B-15).
  - Exam status changes in one place, from a fixed list (B-12, B-17).
- **open**: Where do action classes go? Recommended answer: `app/Actions/<Area>/`, for
  example `app/Actions/Attempt/SubmitAttempt.php`. It is a new base folder, so it needs the
  owner's approval (project rules).

**Consequences**
- Only the controller attempt page survives (Q-7); the Livewire attempt page and its route
  go (B-5, A-11, A-12).
- Dead controllers, stub routes and the unused `AddQuestion` component go in the same area
  refactors (B-1 to B-4, A-27).
- A scheduled command can close expired attempts and open or close assignments on time
  (B-19, T-9); it needs the scheduler on the server (ARD-9).

**Answers**: B-1, B-2, B-3, B-4, B-5, B-12, B-15, B-17, B-19, B-43, D-14, A-27.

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
  can be retried" (PRD, Teacher, must) with the least moving parts. A class of about 32
  students has a few essay questions, so one job is a few API calls. Option 3 adds progress
  per question, which the school does not need yet. Option 1 still blocks the page and hits
  the web server time limit.
- Cost: medium: a job class (the grading action of ARD-4), a queue worker in production
  (ARD-9), and tests with `Http::fake()` (ARD-8).
- **recommended** details:
  - The job runs only for attempts that are finished, and only after the assignment window
    has closed (B-20).
  - The HTTP call has a timeout, and retries with back-off on HTTP 429 and 5xx; other errors
    fail the job at once (B-27, B-28).
  - The job is unique per assignment (Laravel `ShouldBeUnique`), so a second click does not
    start a second run (B-26).
  - State for the teacher: "grading since 10:42", "failed: <reason>, retry", or "done". It is
    kept in the cache (the database store) with the lock, and "done" is read from the
    grades, so the ERD target tables do not change. A column on `exam_assignments` is the
    alternative; it survives a cache clear but changes `ERD.md` section 3.3.
  - A blank or empty-string answer scores 0 and is never sent to the API (B-29, B-30).
  - The job builds its service fresh for each run (B-32).
- What the student sees: "being graded" until the teacher releases results (Q-6, T-14). The
  student never waits on the job.
- What the essay score means: the AI score is a suggestion that the teacher confirms or
  changes (Q-5, B-22). That is a PRD decision; this record only stores the suggestion.

**Consequences**
- Re-grading uses stored vectors (ARD-6), so it costs API calls only for new or changed
  answers.
- **recommended**: Each run logs one line with the assignment id, the number of API calls
  and the tokens used, no answer text (B-36, B-50). Cost: small.
- **must**: Production runs a supervised queue worker, or grading never happens (ARD-9).
- **open**: What is the spending limit? Recommended answer: set a monthly budget on the
  OpenAI project that owns the key, and let the log line above show the use per exam. No
  limit in the app until the logs show a need.

**Answers**: B-20, B-22, B-26, B-27, B-28, B-29, B-30, B-32, B-36, B-37.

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

**Recommended**: option 2, the columns already listed in `ERD.md` section 3.3 (`questions`
and `embeddings` rows).
- Reason: the app never searches by vector; it only compares one answer with one reference.
  A vector database is built for searching millions of vectors. At school scale (one class of
  about 32, a few essays per exam) JSON is small enough, and it is already in the schema.
- Cost: small, one write in the grading action, the invalidation rules below, and the step 5
  migration of `ERD.md` section 4.
- **recommended** rules:
  - The reference vector is stored when the teacher saves the reference answer, with the
    model name.
  - An answer vector and its similarity are stored when the answer is graded. If the answer
    text changes, its vector is deleted.
  - If the reference answer changes, only the reference vector is fetched again; the
    similarities are recomputed from the stored answer vectors without new API calls.
  - A vector whose model name differs from the configured model is treated as missing.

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
  from the Vite bundle and three CDNs, two without a fixed version (F-18, F-19). One bundle
  loads every page's code, including an unused icon set (`resources/js/app.js:1-15`; F-20).
  Alpine is loaded up to three ways (F-19, F-22). Old components live next to the m2 ones
  (F-28 to F-30).
- **today**: m2 fixed the target folders (`docs/specs/m2-ui-foundation.md`, "Target
  structure"), and m4 in `docs/GOALS.md` is "one layout per context, views grouped by role
  and feature, page scripts loaded per page, unused views and duplicate components gone".

**Options**
1. Stay on Blade, Livewire and Alpine; carry out the m2 target structure in m4.
2. Rewrite the front end as a single-page app (Inertia with Vue or React).
3. Keep the current structure and only remove the CDN scripts.

**Recommended**: option 1.
- Reason: m2 built the B2 components in Blade, and m3, m5 and m6 build on them. Option 2
  throws that work away and changes how every page talks to the server. Option 3 leaves five
  heads to fix every time (F-14 to F-17).
- Cost: m4 itself, after m3. The CDN removal is small and is recommended earlier (below).
- **recommended** rules:
  - Layouts: `student`, `exam`, `auth`, then one for teacher and admin in m5 and m6, all with
    the same head (Vite only, locale from config). This follows the m2 list.
  - No script or stylesheet from a CDN (Q-9, F-18). Remove the CDN tags and unused Lucide
    before m4, in m3 for the student and exam pages (F-20). Cost: small.
  - One Alpine: the copy Livewire ships, loaded through Vite with Livewire's documented
    manual bundling. Alpine plugins (Focus) are registered there (F-19, F-22).
  - Page scripts move to `resources/js/pages/` and are loaded only by their page
    (m2 "Target structure").
  - Views are grouped by role and feature (`livewire/<role>/<feature>/`); each old component
    is deleted when the last page that uses it moves to the m2 one (F-28, F-29, F-30).
  - The live exam page is the controller page with Alpine (Q-7); m3 rebuilds it.
- **recommended**: Upgrade Tailwind 4, Vite 7 and Livewire 4 (if released and supported)
  inside m4, in one step (B-54, `backend.md` section 10, open on Livewire). Cost: about a day
  plus a visual check of every page.

**Consequences**
- **must**: The m3 spec is changed before m3 starts so that it rebuilds the controller exam
  page, not the Livewire one (F-1, `frontend.md` Q-F1).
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
  on SQLite, and fit the project rule that nothing listens on a port (workflow section 5).
  Option 2 needs a running server and is slow; option 3 is how the bugs in the audits went
  unnoticed.
- Cost: part of each milestone; the first set before the auth work is about a medium task.
- **must**, before an area is refactored, it has tests of its current correct behaviour and
  of the fixed bug:
  - Auth and authorization: the list in `auth.md` section 10 and PRD section 6.
  - Exam life cycle: start refused outside the window, answers refused after submit or time
    up, only finished attempts graded (PRD section 6).
  - Grading: multiple choice, a blank essay scores 0, an API error fails the run without
    partial grades, no empty string is sent (B-27, B-29, B-30).
  - Role and schema change: the step 0 tests of `ERD.md` section 4.
- **recommended** suites in `.agentic.json`: smoke stays on; switch on `integration` (the
  feature tests above) and `unit` (scoring math) from the auth milestone; `regression`
  means every bug fix adds the test that would have caught it. Cost: none beyond the tests.

**Consequences**
- Factories are completed first, because the tests need them (D-16).
- **open**: Production runs MySQL (`data.md` Q-1) while tests run SQLite; keys and indexes
  behave differently (D-10). Recommended answer: add one CI test run on MySQL when the schema
  milestone starts, for the migration and key tests only.

**Answers**: B-51, D-16, A-11, A-14, A-19, A-1 (each through the tests that must exist first).

**Status: proposed**

---

## ARD-9 Deployment and configuration

**Context**
- **today**: `.github/workflows/ci.yml` deploys on every push to `main` over SSH
  (`ci.yml:3-5`, `:16-23`). On the server it runs `php artisan down`, `git pull`,
  `composer install --no-dev --no-scripts`, `migrate --force`, `npm install`,
  `npm run build`, `optimize`, `up` and `queue:restart` (`ci.yml:26-43`). The workflow runs
  no tests and takes no backup before migrating. `.agentic.json` says `deploy_target: none`.
- **today**: The deploy passes `--no-scripts` (`ci.yml:32`), so the `ide-helper` scripts of
  B-47 do not run there; `package:discover` is run on its own (`ci.yml:34`).
- **today**: `.env.example` lacks the OpenAI key (B-46), sets debug on (B-48), uses the
  database for cache, queue and sessions (B-49), and sets `APP_TIMEZONE=UTC`
  (`.env.example:5`; `backend.md` section 7, open). The repo says nothing about the server's
  PHP version, database engine, queue worker, scheduler, HTTPS or backups.

**Options**
1. Keep the SSH deploy and add the missing safety: tests before deploy, a backup before
   migrate, `npm ci`, and a written list of what the server must run.
2. Build in CI (Composer and assets) and copy the result to the server, so the server only
   switches to the new release.
3. Move to a managed platform (Laravel Forge or Laravel Cloud).

**Recommended**: option 1 now, option 2 when a deploy has failed half-way once.
- Reason: option 1 changes the least and closes the real gaps: untested code reaches
  production, and a migration runs with no backup (ERD section 4 needs backups before steps
  2 and 4). Option 3 is a cost and hosting decision for the owner.
- Cost: small: a test job that the deploy job needs, one backup command, a server checklist
  in the repo.
- **must** on the server, from the other records:
  - A supervised queue worker (ARD-5), restarted on deploy (`ci.yml:43` already sends the
    restart signal).
  - The Laravel scheduler run every minute by cron (ARD-4: closing attempts, opening and
    closing assignments).
  - `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` on HTTPS, and `OPEN_AI_API_KEY` set
    (B-46, B-48; `auth.md` section 3).
- **must**: No deploy runs while an exam is open. `php artisan down` (`ci.yml:28`) takes the
  exam page away from every student sitting it.

**Consequences**
- **must**: Every deploy and every production migration stays an owner approval gate
  (workflow section 6); agents only prepare the configuration.
- `.env.example` gains every key the app reads, with safe defaults (B-46, B-48).

**Open questions** (each with a recommended answer):
- **open** Q-D1: Which PHP version and database engine run in production? Recommended answer:
  PHP 8.4 and MySQL 8; require `^8.4` in `composer.json` (`backend.md` section 10, `data.md`
  Q-1).
- **open** Q-D2: Does a queue worker and a scheduler cron run on the server today?
  `ci.yml:43` restarts workers, which suggests one exists. Recommended answer: confirm, and
  write both down in the server checklist.
- **open** Q-D3: Are database backups taken, and has one been restored? Recommended answer:
  a daily backup kept 30 days, plus one taken by the deploy before `migrate`; restore one on
  a copy before the role migration (ERD section 4, step 4).
- **open** Q-D4: Which time zone do teachers enter times in? Recommended answer:
  `APP_TIMEZONE=Asia/Jakarta`, with a test that a 07:30 WIB exam opens at 07:30 WIB
  (`backend.md` section 7).
- **open** Q-D5: Is Redis planned? Recommended answer: no; the database store is enough for
  one school. Remove `predis/predis` and fix the README (B-49, B-52, B-55).
- **open** Q-D6: Should `.agentic.json` record the deploy target? Recommended answer: yes,
  as "ssh-github-actions", so agents know a push to `main` deploys.

**Answers**: B-37, B-46, B-47, B-48, B-49, B-52, B-55; `data.md` Q-1 and Q-3 (production
engine and backups).

**Status: proposed**

---

## Open: differences found while writing this

- **open**: The audits do not cite `.github/workflows/ci.yml`. `backend.md` section 4 says
  "The repo has no deploy configuration that would start one" (a queue worker). That stays
  true: the workflow only restarts workers (`ci.yml:43`). B-47 says `composer install
  --no-dev` fails at the `ide-helper` step; the actual deploy avoids it with `--no-scripts`
  (`ci.yml:32`), so B-47 is a risk for any other install, not a failure of today's deploy.
  Recommended answer: keep both findings as they are; the TRD cites ARD-9 for the deploy
  facts.
- **open**: ARD-5 keeps the grading state in the cache so that `ERD.md` section 3.3 does not
  change. If the owner prefers a column, `exam_assignments` in `ERD.md` section 3.3 and
  `erd.html` gain `grading_status`. Recommended answer: the cache.
