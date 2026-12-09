# TRD: NIC-Quiz technical requirements and roadmap

What the code must do to close the PRD jobs and audit findings, how each requirement is
checked, and the order of milestones (T028).

## How to read this

- Each sentence is **today** (cited), **must**, **recommended** (reason and cost) or **open**
  (question with a recommended answer).
- Every table row is a **must**. Numbers in a row (limits, sizes) are recommended starting
  values; the owner may change them without changing the requirement.
- **From**: PRD job or question (`S-n`, `T-n`, `H-n`, `AD-n`, `Q-n`) and audit finding (`A-n`
  `audit/auth.md`, `D-n` `audit/data.md`, `B-n` `audit/backend.md`, `F-n`
  `audit/frontend.md`). `P16`, `P22`, `P24` are under "Proposed" in `docs/TASKS.md`.
- **ARD**: the record relied on. ARD records are **proposed**, so how a row is met stays
  recommended until the owner accepts the record; the parts marked **accepted** (Docker,
  FrankenPHP, Redis in ARD-9; Q-7 in ARD-4 and ARD-7) are decided. "none": a fix under any
  architecture.
- **In**: the milestone that delivers it (section 3). "Q-n" in a row: holds as written only
  if the owner answers Q-n as recommended.
- *Render test*: a feature test that renders a page to HTML; *html-shot* screenshots it at
  1440 and 390 px. *Time-travel test*: a test that moves the clock (`$this->travelTo()`).

## 1. Functional requirements

### 1.1 Login and accounts

| R | Must | From | ARD | Check | In |
|---|---|---|---|---|---|
| R-1 | Login is throttled on identifier plus IP: 5 failed tries a minute, then that identifier waits. Classmates on the same IP still log in. No account lock. | S-1, T-1, AD-1; A-1 | ARD-1 | Test: 6th failed try for one NIS refused; another NIS from the same IP logs in. | s1 |
| R-2 | A new password (change, reset) has 8 to 72 characters. Login checks only the 72 maximum (today's minimum is 6, A-9); a shorter password logs in and triggers R-3. | S-2; A-3, A-9 | ARD-1 | Test: 7 characters refused on change and reset; a 6-character password logs in and is sent to the change page. | s1 |
| R-3 | No shared first password: new accounts get a random one, and `must_change_password` sends the user to the change page from every route. Q-3. | S-2; A-2, A-4 | ARD-1 | Test: a flagged user is redirected from each dashboard; the flag clears after a change. | s1 |
| R-4 | An admin sets a one-time password for any user, who must change it at next login; a homeroom teacher does it for their class (Q-1). Q-2. | S-3, AD-9, H-3; A-8 | ARD-1 | Test: admin sets it and the flag; teacher and student callers get 403. | s1 (H-3: m6) |
| R-5 | Login bugs fixed: one message for unknown user and wrong password; a role row without a user does not crash; login pages redirect logged-in users; a password change ends other sessions; no password check per profile view. | S-2, T-1; A-5, A-6, A-7, A-10, A-35 | ARD-1 | One test per finding. | s1 |
| R-6 | One login identifier, one user: `users.login_id` is unique; forms refuse a duplicate NIS or NIP. | S-1, AD-5; A-34, D-02, D-03 | ARD-3 | Migration test: duplicate fails; form test: validation error. | r1 |
| R-7 | Session expiry never costs an exam: autosave extends the session; an expired one gets 419 (CSRF runs first) or 401 on autosave, and the page handles both: "your answers are saved". Q-10. | S-8; `auth.md` section 3; F-3 | ARD-1 | Test with CSRF middleware on: autosave after expiry gets 419, without a session 401 JSON; review of the JS branch for both codes. | e1 |

### 1.2 Who may do what

| R | Must | From | ARD | Check | In |
|---|---|---|---|---|---|
| R-8 | `admin`, `teacher`, `student` middleware run on every Livewire action request, and every action that changes or reveals data calls a policy. Unused gates and policies are removed or wired in. | AD-3, AD-4, AD-5, AD-6; A-19 to A-25, A-27, A-28, A-32, P16 | ARD-2 | Test per admin Livewire action: teacher and student get 403. Review rejects an action without `authorize`. A-27, A-28: component removed or each action authorized. | s1 |
| R-9 | A teacher reads and changes only their own exams, questions and assignments, and results of classes they teach. | T-4, T-5, T-7, T-8, T-10, T-11; A-14 to A-18, A-26, B-11, B-25 | ARD-2 | Test per teacher route and action: another teacher gets 403. | s1 |
| R-10 | `teacher_id`, `student_id` and `status` never come from the request; record ids in Livewire components are `#[Locked]`. | T-5, T-8; A-17, A-21, A-23, B-7, B-12 | ARD-2 | Test: a posted foreign `teacher_id` is ignored; changing a locked id throws. | s1 |
| R-11 | A student opens only their own attempt, and the answer key never reaches the browser during it. The Livewire attempt page and route (`routes/web.php:58`) go (Q-7, answered 2026-12-09). | S-14; A-11, A-12, B-5, B-14 | ARD-2, ARD-4 | Test: another student's attempt gives 403 or 404; `php artisan route:list` has no `exams.attempt`. | s1 |
| R-12 | A student never sees another student's NIS; the classroom page lists names only. | S-12 (new in PRD) | ARD-2 | Render test: no classmate NIS in the HTML. | s1 |
| R-13 | Question HTML is cleaned on save with an allow-list; viewer and editor render only Quill deltas or cleaned HTML. | S-7, T-5; F-2 | none | Test: a saved `<img onerror>` comes back without the handler. | s1 |

### 1.3 Exam life cycle

| R | Must | From | ARD | Check | In |
|---|---|---|---|---|---|
| R-14 | Assignment status has fixed values and transitions, set only by the server; a scheduled command opens and closes assignments on time; publish and delete ask first. | T-8, T-9; B-12, B-19, F-26 | ARD-4, ARD-9 | Unit test of transitions; time-travel test: closed at `end_at`. | e1 |
| R-15 | A student starts only a published assignment of their class, inside its window, once. | S-6; A-13, B-13 | ARD-4 | Tests: before start, after end, unpublished and a second start are refused. | e1 |
| R-16 | Answers are accepted only while the attempt is open; it closes at start plus duration or `end_at`, whichever is first; a scheduled command submits expired attempts with their saved answers; only the server sets the final status. | S-8, S-9; B-16 to B-19, F-7 | ARD-4 | Time-travel tests: a save after time-up is refused; an expired attempt is closed with its answers. | e1 |
| R-17 | The exam page counts down from the server's remaining seconds, not the device clock. | S-8; F-6, B-18 | ARD-4, ARD-7 | Render test: the timer starts from the server value. | m3 |
| R-18 | No answer is lost: the page shows saved, saving, failed-with-retry; a change made during a save is kept; answers save on change and when the page is left. Q-7. | S-7; F-3, F-4, F-5 | ARD-7 | html-shot per save state; offline step in the R-44 keyboard pass: go offline, change an answer during a save, see "failed, retry", go online, retry, leave the page; every answer is stored. | m3 |
| R-19 | Questions cannot change once an attempt has started; an earlier edit reaches students at once. | T-6; B-10, B-39 | ARD-4 | Tests: edit after a start refused; an edit clears the question cache. | e1 |
| R-20 | No debug page: no `dd()` in `app/`; actions throw, callers show a message and report the error. | S-6; B-15, B-43, B-50 | ARD-4 | `grep -rn "dd(" app` is empty; test: a failing start shows a message and is reported. | e1 |
| R-21 | No delete removes graded results: soft deletes above the results, refuse keys below (`ERD.md` section 3.3). | T-10, AD-3, AD-5, AD-6; D-01 | ARD-3 | Test: deleting an exam with grades keeps every grade; a hard delete is refused by the key. | r1 (after step 0, before 1) |

### 1.4 Scoring and results

| R | Must | From | ARD | Check | In |
|---|---|---|---|---|---|
| R-22 | Grading is one queued job per assignment, unique while it runs, only after the window closed, only on finished attempts; the teacher sees "grading", "failed, retry" or "done". | T-11; B-20, B-26, B-37 | ARD-5 | `Queue::fake()` test: one click, one job; a second click, none; an open assignment is refused. | g1 |
| R-23 | The OpenAI call has a timeout and retries with back-off; a failure sets "failed" without crashing; URL, model and key come from configuration. | T-11; B-27, B-28, B-36, B-46 | ARD-5 | `Http::fake()` test: a 500 leaves "failed" and no exception on the page. | g1 |
| R-24 | A blank essay scores 0; each vector belongs to its own answer; no state is kept between runs; a total weight of 0 does not divide by zero. Q-5. | T-11; B-29, B-30, B-32, B-34 | ARD-5 | Unit test per case. | g1 |
| R-25 | Vectors are stored with their model name and reused; a changed answer drops its vector, a changed reference refetches only the reference, another model's vector counts as missing; the similarity is kept. | T-11; D-09, D-12, B-31 | ARD-6 | `Http::fake()` test: grading twice unchanged makes no second call; one changed answer makes one. | g1 |
| R-26 | A teacher can change any essay score, and the grade total follows. Q-5. | T-13; B-22 | ARD-5 | Test: a changed score updates the grade; another teacher gets 403. | g1 (page: m5) |
| R-27 | A student sees scores and reference answers only after the assignment ended and the teacher released results (`exam_assignments.results_released_at`); before that, "being graded" and no `ref_answer` in the response. Q-6. | S-10, S-11, T-14; B-20, B-23, F-13, `auth.md` Q-3 | ARD-5 | Tests: before release the grades and result pages hold no score and no `ref_answer`; after release they do. | g1 |
| R-28 | The result page shows only real data; the pass mark comes from the subject, not a fixed 75. Q-8. | S-10; F-13 | none | Render test: every number comes from a known attempt; the pass mark shown is the subject's. | g1 |
| R-29 | The student dashboard lists every active exam of the class, started or not, and only released scores. | S-4 (new in PRD); B-20 | none | Render test: an unstarted open exam shows; an unreleased score does not. | g1 |
| R-30 | A teacher reads each answer rendered with the exam's question viewer. | T-12; F-25 | ARD-7 | Render test of the correction page per question type. | m5 |
| R-31 | A teacher downloads the grades of a class they teach as a spreadsheet. | T-15 (new in PRD) | ARD-2 | Test: own class returns rows; another class gets 403. | m5 |
| R-32 | The teacher dashboard shows only real data, or nothing. | T-2; F-24 | ARD-7 | Render test with known exams and classes. | m5 |

### 1.5 Roles, school data and admin

| R | Must | From | ARD | Check | In |
|---|---|---|---|---|---|
| R-33 | Every person is one `users` row with one `role`; the role tables go in the five releases of `ERD.md` section 4; code checks the role before storing a user id as a student or teacher. | AD-5, AD-6; D-05, D-07, D-08, D-14, A-29 to A-31, B-38, B-41 | ARD-3 | `ERD.md` section 4, "Check before the next step"; test: a teacher's id as `student_id` is refused. | r1 |
| R-34 | The admin types the real NIS of a new student; nothing is generated. | AD-5; D-03 | ARD-3 | Form test: the stored NIS is the one typed. | r1 |
| R-35 | Classes and results are kept per school year; promoting students keeps last year's class and grades readable. Q-4. | AD-10; D-11 | ARD-3 | Test: after promotion, last year's enrollment and grades are shown. | r1 (page: m6) |
| R-36 | The admin manages subjects, teachings and timetable, one teaching per class and subject (Q-11); stub and broken routes go. | AD-6, AD-8; B-1 to B-4, D-09 | ARD-4 | Test per action; a duplicate teaching is refused; no admin route answers 500. | m6 |
| R-37 | The admin creates another admin. | AD-11 (new in PRD) | ARD-2 | Test: admin creates one; a teacher gets 403. | m6 |
| R-38 | A homeroom teacher sees their class list and its results in every subject. Q-1. | H-1, H-2; D-05 | ARD-2, ARD-3 | Test: own class shown; another class gets 403. | m6 |
| R-39 | Seeders and factories match the schema. | AD-3; D-04, D-16 | ARD-8 | A test runs `ProductionSeeder` on in-memory SQLite; each factory makes a valid row. | s1 (factories), r1 (seeders) |

## 2. Non-functional requirements

| R | Must | From | ARD | Check | In |
|---|---|---|---|---|---|
| R-40 | **Security, server**: debug off, `secure` session cookie over HTTPS, `.env.example` lists every key the app reads with safe values and no secret. Secrets (`APP_KEY`, database and Redis passwords, the OpenAI key) reach the containers only from the server's env file (mode 600, `env_file:`), never from the image, the repo or a CI log; that file is backed up with the database. | B-46, B-48; `auth.md` section 3 | ARD-9 | The owner ticks the server checklist; review of `.env.example` against `env(` in `config/`; `docker run --rm <image> ls -a /app` shows no `.env`. | o1 |
| R-41 | **Security, dependencies**: no high advisory at release; unused packages removed (`laravel/sail`; `predis/predis`, as phpredis is the Redis client), with the owner's approval. | P24; B-49, B-52, B-53 | ARD-9 | CI runs `npm audit --omit=dev` and `composer audit --locked`, no high; `composer show predis/predis` fails. | o1 |
| R-42 | **Security, scripts**: nothing loads from a CDN; one Alpine, the copy Livewire ships. Q-9. | F-18, F-19, F-21 to F-23 | ARD-7 | `grep -rnE "jsdelivr\|unpkg\|cdnjs" resources/views` is empty. | m3 (student, exam), m4 (rest) |
| R-43 | **Performance**: one whole class sits one exam at once with no lost answer. N is the largest `classrooms.capacity` the school confirms; until then 32 (`audit/data.md` line 400). A save costs the same number of queries however long the exam is. | PRD section 6; F-5 | ARD-4, ARD-8 | Test: N attempts start, save and submit, every answer stored; query count asserted per save. Load test: section 4. | e1 |
| R-44 | **Accessibility**: student pages meet WCAG 2.1 AA: text contrast 4.5:1, focus indicator 3:1, keyboard and screen reader use, `lang="id"`, dialogs with `role="dialog"` and a focus trap, error toasts that stay. | S-13; F-14, F-31, F-32, P22 | ARD-7 | m3 render tests and html-shot; contrast list as in T013; options are labelled radios; one keyboard pass by the owner, with R-18's offline step. | m3 (m5, m6 for theirs) |
| R-45 | **Deploys by image**: CI builds the image (`npm ci`, Composer without dev packages) tagged with the commit and runs the tests on SQLite and on MySQL 8 before pushing it; the deploy pulls that tag, backs up, runs `migrate` in a one-off container, then replaces `app`, `worker` and `scheduler`; roll back by starting the previous tag. No deploy while an exam is open. Every deploy and production migration stays an owner approval gate. | ARD-9 context (`.github/workflows/ci.yml:3-43`) | ARD-9 | `ci.yml`: the push job needs the test jobs, the deploy job needs push and a required reviewer; the deploy log shows backup, migrate, `up -d` in that order; the checklist has the "no open exam" step; a rollback to the previous tag is tried once. | o1 |
| R-46 | **Backups**: a daily `mysqldump` of the `mysql` container, kept 30 days, outside its volume and copied off the server; one more before every `migrate`; one restored into a throwaway MySQL container before ERD step 4, then once a term. Q-D3. | `ERD.md` section 4 | ARD-9 | The deploy log shows the backup and its size; the owner records the restore in `docs/DECISIONS.md`. | o1 (restore: r1) |
| R-47 | **Time**: times are entered and shown in WIB; `APP_TIMEZONE` is the same in `app`, `worker` and `scheduler`. Q-D4. | `backend.md` section 7 | ARD-9 | Time-travel test: a 07:30 WIB exam opens at 07:30 WIB; `docker compose config` shows one `APP_TIMEZONE`. | o1 |
| R-48 | **Logging**: one line per grading run with assignment id, API calls and tokens, no answer text; caught errors are reported. | B-36, B-50 | ARD-5 | Test with a log spy. | g1 |
| R-49 | **Tests first**: an area has tests of its correct behaviour and of the bug before it is refactored; every bug fix adds a test; suites `unit` and `integration` on from s1. | B-51; `auth.md` section 10 | ARD-8 | `tests` in `.agentic.json`; each milestone's first task lists its tests. | s1 onwards |
| R-50 | **Containers**: one `Dockerfile` (FrankenPHP, PHP 8.4, `pdo_mysql`, `redis` and `pcntl` extensions (`pcntl` so the queue worker can enforce `--timeout` and stop cleanly on SIGTERM during a deploy), Composer without dev packages and `--no-scripts`, assets built in a Node stage) and one `compose.yaml` with `app`, `worker` (`queue:work`) and `scheduler` (`schedule:work`) from that image, MySQL 8 and Redis; health checks on `app` (`/up`), `mysql` and `redis`; volumes for MySQL, Redis, `storage/app` and, in the own-certificates case only (Q-D8), FrankenPHP's Caddy data; logs to standard error; only `app` is reachable from outside. Development adds `compose.dev.yaml`. Octane stays off. | Owner 2026-12-09 (`docs/DECISIONS.md:5`); B-37, B-47 | ARD-9 | CI builds the image; `docker compose config` passes; on the server `docker compose ps` shows every service healthy; when the worker process exits (e.g. `docker compose exec worker php artisan queue:restart`, or `--max-time` running out), Docker starts it again (`restart: unless-stopped`) and `docker compose ps` shows it up. | o1 |
| R-51 | **Redis**: cache, sessions, queue and maintenance mode use Redis through phpredis; Redis persists to its volume (append-only); the switch from the database store happens with no exam open. Q-D5 (answered yes). | Owner 2026-12-09; B-49, B-55 | ARD-9 | in the `app` container `php artisan config:show cache.default`, `config:show session.driver`, `config:show queue.default` and `config:show app.maintenance.store` each show `redis`, and `config:show app.maintenance.driver` shows `cache` (the store is used only with that driver, `config/app.php:122-123`); a logged-in session survives `docker compose up -d` with a new app image and a Redis restart. | o1 |
| R-52 | **HTTPS**: FrankenPHP's own certificates if the server hosts only this app; otherwise the server's existing proxy forwards to the app port on `127.0.0.1` and the app trusts that proxy. No nginx container. Q-D8, Q-D9. | `auth.md` section 3; ARD-9 | ARD-9 | `curl -sI http://<domain>` redirects to `https://`; a feature test with `X-Forwarded-Proto: https` from the trusted proxy gets `https://` links (proxy case only). | o1 |

## 3. Roadmap

**recommended**: this order. Reason: critical security first (A-1, A-11 to A-26, F-2), then
the exam rules the new pages rely on, then the data change, which carries the most risk and
needs the owner's database checks. Critical, but later: A-13 in e1 (needs the actions of
ARD-4; cost: windows unenforced until e1); D-01 in r1 (needs step 0 checks and a backup;
cost: a delete removes grades until then); F-18 in m3 and m4 (they rewrite those heads; cost:
CDN scripts stay until then). Size: S is 1 to 3 tasks, M 4 to 6, L 7 to 10.

| # | Milestone | Goal | Done when | After | Size |
|---|---|---|---|---|---|
| 1 | d1-product-docs | Audit, PRD, ERD, ARD, TRD | its row in `docs/GOALS.md`: read by the owner, roadmap re-planned | - | M |
| 2 | o1-deploy-safety | The app runs in Docker (FrankenPHP, MySQL 8, Redis, worker and scheduler containers); a push to `main` cannot deploy untested code or migrate without a backup | R-40, R-41, R-45 to R-47 (R-46 restore: r1), R-50 to R-52; today's database moved into the `mysql` container; `.agentic.json` records the deploy target | d1; Q-D1 to Q-D4, Q-D6 to Q-D10 (ARD-9) | M |
| 3 | s1-auth-and-access | Each user reaches only their own pages and records; login hardened; P16 closed | R-1 to R-5, R-8 to R-13, R-39 (factories), R-49; `users.must_change_password` in an additive migration; the tests of `auth.md` section 10 pass | d1; o1 first is recommended, as merging s1 deploys | L |
| 4 | e1-exam-lifecycle | The server decides when an attempt opens, saves and closes | R-7, R-14 to R-16, R-19, R-20, R-43 | s1 | M |
| 5 | m3-student-pages | Student pages on the B2 components (existing spec) | its `docs/GOALS.md` row, plus R-17, R-18, R-42, R-44 | d1; m3 spec corrected first (Pages row "Exam attempt", rules 1 and 6; F-1, F-3, Q-7); s1; e1 recommended | L |
| 6 | g1-scoring-queue | Grading in the background, correct, shown only when released | R-22 to R-29, R-48; one additive migration: `exam_assignments.results_released_at`, `embeddings.model`, `questions.ref_answer_embed_model`, UQ `embeddings.answer_id`; the `worker` container (o1) runs the grading jobs in production | e1; o1; owner's duplicate check on `embeddings.answer_id` | M |
| 7 | r1-roles-and-schema | One `users` table with a role; no delete removes results | R-6, R-21, R-33 to R-35, R-39 (seeders), R-46 (restore before step 4); ERD step 0, then 5, then 1 to 4 | s1; o1 (backups); owner's duplicate checks; Q-4, Q-E1 to Q-E3 | L |
| 8 | m4-frontend-structure | One layout per context, scripts per page; Tailwind 4, Vite 7 and Livewire 4 (if released and supported) in one step (ARD-7) | its `docs/GOALS.md` row, plus R-42 on every page | m3 | L |
| 9 | m5-teacher-pages | Teacher pages on the B2 components | R-30 to R-32, R-44; score change and release (g1) have pages | m4, g1 | L |
| 10 | m6-admin-pages | Admin and homeroom pages on the B2 components | R-36 to R-38, R-44; promotion (R-35) and homeroom reset (R-4) have pages | m4, r1 | L |

- **recommended**: m3 may run beside e1 (views against server). Cost: the exam page is checked
  again when e1 lands.
- **recommended**: ERD step 5 (R-21) may move into s1 to close D-01 sooner, and step 0's
  duplicate checks and backup move with it. Cost: the refuse key on `exam_takers.student_id`
  is made twice.
- **must**: a column needed before r1 comes in an additive migration of the milestone that
  needs it (s1, g1 rows); of it and ERD steps 1 and 5 (`ERD.md` section 4), whichever runs
  later skips what exists.

## 4. Open questions the roadmap waits on

Each is **open** unless listed as answered; the recommended answer is in the cited document.

- Answered on 2026-12-09: PRD Q-7 (controller exam page) and ARD-9 Q-D5 (Redis is used).
- Before s1: PRD Q-2, Q-3; the `app/Actions/` folder (ARD-4, a new base folder).
- Before e1: PRD Q-10. Before e1 and g1: PRD Q-5, Q-6, Q-8; the spending limit (ARD-5); for
  g1 also the owner's duplicate check on `embeddings.answer_id` (`ERD.md` section 4).
- Before o1: Q-D1 to Q-D4 and Q-D6 to Q-D10 (ARD-9: PHP version, what runs today, backups,
  time zone, deploy target, server size, other sites and proxy, domain, registry); the
  removal of `predis/predis` and `laravel/sail` (a dependency change). Before r1: PRD Q-4,
  Q-11; Q-E1 to Q-E3 (ERD); the duplicate checks of `ERD.md` section 4, step 0. Before m6:
  PRD Q-1.
- **open**: R-13 needs an HTML cleaner, a new dependency. Recommended answer: approve
  `mews/purifier` (HTML Purifier).
- **open**: R-28 needs a pass mark per subject (Q-8), but `courses` in `ERD.md` section 3.3 has
  no such column. Recommended answer: add `courses.pass_mark` to the ERD and `erd.html` once
  Q-8 is answered.
- **open**: R-43's test runs on SQLite and on MySQL 8 in CI, which is no load test. Which load test, and how many classes at once?
  Recommended answer: before the first real exam after e1, the owner runs N browsers against a
  copy of production; one class at a time until the school says otherwise.
