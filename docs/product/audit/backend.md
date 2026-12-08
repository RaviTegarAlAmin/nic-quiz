# Audit: backend

Part C of T024. What the server side of NIC-Quiz does today and what is wrong with it.
Evidence comes from reading the code only: no database query, no `.env`, no running the app,
no tests run. Paths are relative to the repository root.

How to read this file:

- Each finding has an id (`B-1`, `B-2`, ...), a **severity** and a `file:line`.
  - **critical**: security hole or data loss.
  - **major**: wrong or fragile behaviour.
  - **minor**: cleanliness, dead code, small risk.
- Each statement is marked as one of:
  - **today**: what the code does now, with a citation.
  - **must**: a requirement.
  - **recommended**: a suggestion, with the reason and the cost.
  - **open**: a question for the owner, with a recommended answer.
- Who may call a route or a Livewire action (authorization) is covered in `audit/auth.md`.
  Tables, columns and indexes are covered in `audit/data.md`. This file names those gaps only
  where they change the exam life cycle, and points to the other file.

Terms used:

- **Livewire component**: a PHP class whose public methods the browser can call over HTTP.
  Each such method is an "action".
- **Exam assignment**: one exam given to one class (one row in `exam_assignments`). Its
  `status` is `not_started`, `ongoing`, `on_hold` or `finished`.
- **Exam taker**: one student's attempt at one assignment (one row in `exam_takers`).
- **Embedding**: a list of numbers that OpenAI returns for a text. Two texts with similar
  meaning get similar lists. **Cosine similarity** measures how close two lists are, from -1
  (opposite) to 1 (same).
- **Queue**: a list of jobs that a separate worker process runs later, outside the web request.

---

## 1. Where the logic lives

**today**: logic is spread over four places with no rule for which goes where.

| Place | What is there |
|---|---|
| Controllers (`app/Http/Controllers`, 19 classes plus the base `Controller`) | Page loading, the old exam attempt (JSON autosave and submit), the question editor autosave. Many are empty stubs. |
| Livewire components (`app/Livewire`, 45 classes) | Most admin screens, exam creation, assigning, publishing, grading button, student dashboard. Database writes happen inside the actions. |
| Services (`app/Services`, 11 classes) | Grading (`Grade/`), dashboards, classroom queries and actions, schedule, the user-to-role resolver. |
| Models (`app/Models`) | Relations, a few helpers (`ExamTaker::isFinished`, `ExamAssignment::isEnded`), cache clearing in `Student::booted`. |

Findings:

- **B-1 (minor)** today: resource routes point at stub methods that return an empty page.
  `routes/web.php:99-100` registers full resources for `CourseController` and
  `TeachingController`; every method is an empty `//` body
  (`app/Http/Controllers/Admin/CourseController.php:13-63`,
  `app/Http/Controllers/Admin/TeachingController.php:13-63`). Same for
  `app/Http/Controllers/Admin/StudentController.php:26-68`,
  `app/Http/Controllers/ExamAssignmentController.php:24-66`, and `ExamController::store` and
  `update` (`app/Http/Controllers/ExamController.php:86-89`, `:112-115`).
- **B-2 (minor)** today: `routes/web.php:97` registers a full resource for
  `Admin\TeacherController`, but the class has only `index`
  (`app/Http/Controllers/Admin/TeacherController.php:9-12`). The other six routes end in a
  server error (missing method).
- **B-3 (minor)** today: dead classes that nothing routes to or renders:
  `app/Http/Controllers/ClassroomController.php` (imported at `routes/web.php:9`, never used),
  `app/Http/Controllers/Admin/ClassroomController.php` (not in any route),
  `app/Http/Controllers/api/student/exam/ExamAttemptController.php` (a copy of the student
  controller; `routes/api.php:1` is empty although `bootstrap/app.php:13` loads it),
  `app/Livewire/Question/AddQuestion.php` (253 lines; no view renders it, the question editor
  uses `resources/js/question-editor.js:277` and `QuestionEditorController` instead),
  `ExamController::indexStudent` (`app/Http/Controllers/ExamController.php:58-64`).
- **B-4 (minor)** today: `routes/web.php:13` imports `ExamAttemptConroller` (misspelt, does not
  exist), `routes/web.php:15` imports `student\grade\GradeController` (does not exist) and
  `routes/web.php:26` imports `App\Livewire\Student\Grade` (a namespace, not a class). PHP does
  not fail on unused imports, so this is noise, not an error.
- **B-5 (major)** today: two student exam attempt implementations exist side by side. The
  "Start" button goes to the controller version
  (`app/Http/Controllers/StudentExamController.php:103` redirects to route `exam-attempt`,
  `routes/web.php:60`), which saves through `fetch` calls in
  `resources/js/exam-attempt.js:226` and `:265`. The Livewire version
  `app/Livewire/Student/ExamAttempt.php` is still routed (`routes/web.php:58`) and reachable by
  URL, with its authorization commented out (B-14). Fixes made in one are not in the other.
- recommended: one rule, "controllers and Livewire actions validate, authorize and call one
  action or service class; they do not write to the database themselves". Reason: grading,
  starting and submitting an exam are each written twice today. Cost: a refactor per area,
  safe only after tests exist (section 9). Decided in ARD record 4.

## 2. Exam life cycle, creation to grading

The steps as the code runs them today, then the findings per step.

1. A teacher creates an exam: `ExamController::create` shows the form
   (`app/Http/Controllers/ExamController.php:69-81`), the Livewire action
   `AddExam::addExam` saves it (`app/Livewire/Exam/AddExam.php:45-57`).
2. The teacher writes questions in the question editor. The browser posts all changes to
   `/teacher/exams/autosave` (`resources/js/question-editor.js:277`), handled by
   `QuestionEditorController::autoSave`
   (`app/Http/Controllers/teacher/exam/QuestionEditorController.php:13-124`).
3. The teacher assigns the exam to classes with a duration, start and end time:
   `AssignClasses::assignExam` (`app/Livewire/ExamAssignment/AssignClasses.php:51-74`) creates
   one assignment per class with status `not_started` (`:60`).
4. The teacher publishes and changes the status by hand: `DataTable::publishExam` and
   `DataTable::changeStatus` (`app/Livewire/DataTable.php:40-74`).
5. A student sees published assignments for the class
   (`app/Http/Controllers/StudentExamController.php:16-39`) and presses Start:
   `startAttempt` creates the exam taker row (`:74-109`).
6. The student answers. The page saves answers every few seconds
   (`resources/js/exam-attempt.js:53`, `:226`) to `ExamAttemptController::autoSave`
   (`app/Http/Controllers/student/exam/ExamAttemptController.php:74-110`) and submits through
   `submitExam` (`:112-138`). The countdown runs in the browser only
   (`resources/js/exam-attempt.js:177-188`, fed by
   `resources/views/exam-attempt/main.blade.php:42-43`).
7. The teacher opens the grades page and presses the grading button
   (`resources/views/livewire/grade/teacher/teacher-grade-index.blade.php:78`). That calls
   `TeacherGradeIndex::correction` (`app/Livewire/Grade/Teacher/TeacherGradeIndex.php:20-24`),
   which runs `CorrectionService::correction` inside the same request (section 3).
8. The teacher can read each student's answers on the correction page
   (`app/Livewire/Grade/Teacher/Correction.php`). The student sees the result at
   `StudentExamController::result` (`app/Http/Controllers/StudentExamController.php:42-71`).

Findings, in life-cycle order:

- **B-6 (minor)** today: exam titles must be unique across the whole school, not per teacher:
  `'title' => 'required|string|min:5|unique:exams,title'`
  (`app/Livewire/Exam/AddExam.php:30`). Two teachers cannot both name an exam
  "Ulangan Harian 1". The course id is only `required` (`:31`); whether the teacher teaches
  that course is not checked (see `audit/auth.md`).
- **B-7 (critical)** today: the question editor trusts the request body. `teacher_id` comes from
  the client (`app/Http/Controllers/teacher/exam/QuestionEditorController.php:17`, used at
  `:52` and `:83`), and deleted question ids are deleted without checking the exam
  (`:113-114`). Authorization detail is in `audit/auth.md`.
- **B-8 (minor)** today: `QuestionEditorController.php:113` reads
  `$validated['deleted_questions']` without a default, while the rule at `:41` makes the key
  optional. A request without that key fails with an "undefined array key" error and the whole
  save is rolled back. The editor always sends the key today
  (`resources/js/question-editor.js:290`), so this is latent.
- **B-9 (minor)** today: question `type` accepts any string
  (`QuestionEditorController.php:23`, `:34`). Grading only knows `essay` and
  `multiple_choice` (`app/Services/Grade/CorrectionService.php:74`, `:77`); a question of any
  other type still counts in the total weight (`:40`), so every student loses those points.
- **B-10 (major)** today: questions can be edited or deleted after the exam is assigned,
  while students sit it, and after grading. Nothing in `QuestionEditorController::autoSave`
  checks assignment status. Students may then hold answers to deleted questions (cascade, see
  `audit/data.md`) and stored scores no longer match the questions. The student page also
  caches questions for 30 minutes (B-39), so students keep seeing the old text.
- **B-11 (critical)** today: `AssignClasses::assignExam` creates assignments for every teaching
  id the browser sends (`app/Livewire/ExamAssignment/AssignClasses.php:55`), not only those
  loaded for this exam at `:88-91`. Authorization detail in `audit/auth.md`.
- **B-12 (major)** today: assignment status is set by hand and accepts any value.
  `DataTable::changeStatus(int $assignmentId, $status)` writes whatever string arrives
  (`app/Livewire/DataTable.php:63-65`); the allowed list `ExamAssignment::$status`
  (`app/Models/ExamAssignment.php:13`) is never used to validate it. Nothing moves an
  assignment to `ongoing` at `start_at` or to `finished` at `end_at`: there is no scheduler
  (`routes/console.php:6-8` only has the default `inspire` command) and no `app/Console`.
- **B-13 (major)** today: a student can start an exam that should not be open.
  `startAttempt` refuses only `finished` and `on_hold`
  (`app/Http/Controllers/StudentExamController.php:83`). It accepts `not_started`, does not
  check `published`, and ignores `start_at` and `end_at`. A student in the class who posts to
  `/student/exams/{assignment}/attempt` can open an unpublished exam before its start time.
- **B-14 (critical)** today: the Livewire attempt page has its authorization commented out
  (`app/Livewire/Student/ExamAttempt.php:128-134`). It loads any exam taker by id
  (`:124`) and saves answers for it (`:71-80`). Any logged-in student can open
  `/student/exams/attempt/{id}` for another student's attempt. A gate for this,
  `start-attempt`, is defined (`app/Providers/AppServiceProvider.php:25-27`) but never used.
  Full analysis in `audit/auth.md`.
- **B-15 (major)** today: `dd('gagal')` is left in production code
  (`app/Http/Controllers/StudentExamController.php:106`). If creating the attempt fails, the
  student sees a debug dump page instead of the message on `:107`, which can never run.
- **B-16 (critical)** today: the server never enforces the time limit. The countdown is
  computed in the browser from `start_at` and `duration`
  (`resources/js/exam-attempt.js:177-188`). `autoSave` accepts answers at any time and in any
  state: it checks owner and question ids, not `finished_at`, `status`, duration or the
  assignment's `end_at` (`app/Http/Controllers/student/exam/ExamAttemptController.php:74-110`).
  A student can keep changing answers after submitting, after the time is up, and after
  grading. The Livewire version behaves the same (`app/Livewire/Student/ExamAttempt.php:65-100`).
- **B-17 (major)** today: the student decides the final status. `submitExam` validates
  `status` only as `required|string` and saves it
  (`app/Http/Controllers/student/exam/ExamAttemptController.php:117`, `:126`). The browser
  sends `finished` (`resources/js/exam-attempt.js:276`), but any value is stored; sending
  `ongoing` reopens a finished attempt, because the page only blocks status `finished`
  (`app/Http/Controllers/student/exam/ExamAttemptController.php:22`).
- **B-18 (major)** today: the Livewire timer ignores time already used. `Timer::mount`
  computes the used minutes and then overwrites them with `0` under a "Debug minutes" comment
  (`app/Livewire/Student/ExamAttemptComponent/Timer.php:42-48`). Reloading the page restarts
  the full duration.
- **B-19 (major)** today: attempts that are never submitted stay `ongoing` forever. Only the
  browser's submit call sets `finished_at` (`ExamAttemptController.php:125-128`); nothing on the
  server closes attempts when the time or the assignment ends (no scheduler, B-12).
- **B-20 (major)** today: grading can run while the exam is still open, and grades every exam
  taker, finished or not. `TeacherGradeIndex::correction` checks neither the assignment status
  nor the takers' `finished_at` (`app/Livewire/Grade/Teacher/TeacherGradeIndex.php:20-24`);
  `CorrectionService::correction` loops over all takers (`app/Services/Grade/CorrectionService.php:67`).
  Together with B-16, a student can change answers after the grade is stored, and the next
  grading run uses the new answers.
- **B-21 (minor)** today: `TeacherGradeIndex::correction` takes an `ExamAssignment
  $currentAssignment` argument and ignores it; it grades `$this->currentAssignment`
  (`app/Livewire/Grade/Teacher/TeacherGradeIndex.php:20-21`).
- **B-22 (major)** today: a teacher cannot change a score by hand. The correction page only
  reads answers (`app/Livewire/Grade/Teacher/Correction.php:104-128`); no method writes a score.
  The essay score from the embeddings (section 3) is final.
- **B-23 (minor)** today: `StudentExamController::result` loads the same answers twice
  (`app/Http/Controllers/StudentExamController.php:56` and `:58-60`) and does not check that
  the assignment is finished or graded before showing it.
- **B-24 (minor)** today: the student exam list filters with an unqualified `classroom_id`
  inside `whereHas('teaching.classroom', ...)`
  (`app/Http/Controllers/StudentExamController.php:29-31`). The `classrooms` table has no such
  column, so the database resolves it to the outer `teachings.classroom_id`. It works, but by
  accident; `whereHas('teaching', fn ($q) => $q->where('classroom_id', ...))` says what is meant.
- **B-25 (critical)** today: `ExamController::destroy` deletes any exam by id
  (`app/Http/Controllers/ExamController.php:120-125`); the policy hook that would check the
  owner is commented out (`:18-21`). Deleting an exam with graded assignments removes the
  grades with it: the foreign keys cascade from exam to assignments to attempts to grades
  (`database/migrations/2025_08_16_042852_create_exam_assignments_table.php:20`,
  `2025_08_16_042853_create_exam_takers_table.php:20`,
  `2025_08_16_042856_create_grades_table.php:20`; see `audit/data.md` D-01). Authorization in
  `audit/auth.md`.

must (from the findings above, detailed in the TRD):

- The server decides when an attempt is open, accepts answers only while it is open, and
  closes it at the time limit or the assignment's `end_at`, whichever comes first.
- Assignment status follows a fixed set of transitions, checked on the server.
- Grading runs only on finished attempts.

## 3. Essay scoring through OpenAI embeddings

**today**, how it works:

- `CorrectionService::correction` (`app/Services/Grade/CorrectionService.php:36-210`) loads
  every taker and answer of one assignment (`:38`).
- Multiple choice: an answer scores 1 if it equals `ref_answer`, else 0
  (`:212-215`), times the question weight (`:94`).
- Essays: answers are grouped per question (`:123-131`). For each essay question one HTTP call
  sends the reference answer and all student answers to OpenAI
  (`:237`, `app/Services/Grade/OpenAIEmbeddingService.php:30-36`, model
  `text-embedding-3-small` at `:33`). The cosine similarity of each student answer to the
  reference is computed in PHP (`app/Services/Grade/CosineSimilarityService.php:15-37`).
- The similarity, from -1 to 1, is mapped to 0 to 1 as `(similarity + 1) / 2` and multiplied
  by the weight (`CorrectionService.php:267-268`).
- All answer scores and one grade per taker are written in one transaction
  (`CorrectionService.php:191-204`; `grades.exam_taker_id` is unique since
  `database/migrations/2025_10_16_025411_add_unique_index_to_grade_table.php:15`).
- It runs synchronously, inside the Livewire request of the grading button
  (`app/Livewire/Grade/Teacher/TeacherGradeIndex.php:21`). The teacher's page waits for every
  OpenAI call.

Findings:

- **B-26 (major)** today: grading runs inside the web request, one OpenAI call per essay
  question in a loop (`app/Services/Grade/CorrectionService.php:222-243`). A slow or failing
  API blocks the teacher's page; a long run hits the PHP or web server time limit and nothing
  is saved. The button can be pressed again while it runs; nothing prevents two runs at once.
- **B-27 (major)** today: an OpenAI error crashes grading.
  `OpenAIEmbeddingService::embedding` returns `['error' => ...]` on an API error
  (`app/Services/Grade/OpenAIEmbeddingService.php:38-40`). `CorrectionService` does not check
  for it and passes it to the similarity code (`CorrectionService.php:237-241`), which finds no
  vectors and returns an empty list. The mapping step then reads
  `$this->similarityScores[$row_index][$index]` for an index that does not exist
  (`CorrectionService.php:267`), which Laravel turns into an exception. A network failure
  (timeout, DNS) throws from `Http::post` (`OpenAIEmbeddingService.php:30-36`) with no
  `try`. No error is logged and the teacher gets a generic error page. Nothing is saved, so
  no data is lost, but no grades either.
- **B-28 (major)** today: no timeout, retry or back-off on the OpenAI call
  (`app/Services/Grade/OpenAIEmbeddingService.php:30-36`). A rate-limit reply (HTTP 429) is
  handled like any other error (B-27).
- **B-29 (major)** today: a blank essay earns half the points. An answer that is `null` gets
  no embedding, its similarity is set to `0.0`
  (`app/Services/Grade/CosineSimilarityService.php:27-30`), and `(0 + 1) / 2 = 0.5` of the
  weight is awarded (`CorrectionService.php:267-268`). Answer rows with `null` exist whenever a
  student opens a question and moves on (`app/Livewire/Student/ExamAttempt.php:71-80`) or the
  autosave sends an empty answer
  (`app/Http/Controllers/student/exam/ExamAttemptController.php:81`, `:101`). More generally, the
  mapping gives at least half the weight to any answer whose similarity is 0 or more.
- **B-30 (major)** today: empty strings make the embeddings land on the wrong student. The
  filter before the API call drops only `null` (`!== null`,
  `app/Services/Grade/OpenAIEmbeddingService.php:28`), so an empty string `''` is sent. The
  mapping after the call treats `''` as missing (`!= null`, `:49`) and does not advance the
  response index. If the API accepts the empty input, every later student in that question
  gets the embedding of the student before them. If the API rejects it, grading crashes (B-27).
  New questions are saved with `ref_answer` `''` by default
  (`app/Http/Controllers/teacher/exam/QuestionEditorController.php:58`), so an essay without a
  reference answer hits this path at index 0.
- **B-31 (major)** today: embeddings are computed and thrown away. The `embeddings` table and
  model exist (`database/migrations/2025_08_16_042855_create_embeddings_table.php:15-20`,
  `app/Models/Embedding.php`, `app/Models/Answer.php:23-24`) and the correction page loads the
  relation (`app/Livewire/Grade/Teacher/Correction.php:112`), but nothing writes to it. Every
  grading run pays OpenAI again for every answer. Storage format is covered in
  `audit/data.md`.
- **B-32 (minor)** today: `CorrectionService` keeps state in properties
  (`app/Services/Grade/CorrectionService.php:17-21`) that are never reset. It is correct only
  because Laravel builds a new instance for each action call. Reused for two assignments (for
  example in a queued job worker that keeps the object), the second run would include the
  first run's essays.
- **B-33 (minor)** today: one extra query per essay answer: `$answer->examTaker->id`
  (`app/Services/Grade/CorrectionService.php:127`) lazy-loads the taker that is already in
  `$examTaker`.
- **B-34 (minor)** today: an exam whose questions have total weight 0 (or no questions)
  divides by zero (`CorrectionService.php:113`, `:168`).
- **B-35 (minor)** today: production code imports PHPUnit helpers
  (`CorrectionService.php:12`, `app/Livewire/Student/ExamAttempt.php:13`,
  `app/Models/ExamTaker.php:7`). They are unused; on a server installed without dev packages
  they would fail only if called. The service also has crude comments (`CorrectionService.php:31-33`,
  `:99`) and a commented `dd` (`:186`).
- **B-36 (minor)** today: the API URL and model name are hard-coded
  (`app/Services/Grade/OpenAIEmbeddingService.php:15`, `:33`); there is no cost limit, no
  count of calls, and no log of tokens used.

recommended (ARD record 5 decides): move grading into a queued job per assignment, with a
timeout, retries with back-off on 429 and 5xx, a "grading" state the teacher can see, and a
lock so one assignment is graded once at a time. Reason: B-26 to B-28. Cost: a job class, a
status column or cache flag, a queue worker in production (section 4), and tests with a faked
HTTP client.

recommended: score blank answers as 0 without calling the API, send no empty strings, and
store embeddings so a re-grade does not pay twice. Reason: B-29 to B-31. Cost: small code
changes; the scoring formula itself is a product decision, see the open question below.

open: is `(similarity + 1) / 2` the scoring rule the school wants? Recommended answer: no.
Keep the embedding score as a suggestion, let the teacher confirm or change each essay score
(B-22), and calibrate the mapping on a sample of graded essays before trusting it.

## 4. Queues

- **B-37 (minor)** today: a queue is configured but unused. The default connection is
  `database` (`config/queue.php:16`, `.env.example:39`), the `composer dev` script starts a
  worker (`composer.json:63`), and tests run jobs synchronously (`phpunit.xml:30`). There is no
  `app/Jobs` directory, no class implements `ShouldQueue`, and nothing is dispatched to a
  queue. All slow work (grading, Excel import and export) runs inside the web request.
- must: if grading moves to a queue, production runs a supervised queue worker. The repo has
  no deploy configuration that would start one (open question for ARD record 9).

## 5. Caching

**today**: the default store is the database (`config/cache.php:18`, `.env.example:41`);
tests use the array store (`phpunit.xml:25`). Four places cache data, under three keys:

| Where | Key | Lifetime | Cleared |
|---|---|---|---|
| `app/Services/User/EntityResolver.php:16` | `user:{id}:entity` (the user's student, teacher or admin row) | 8 hours | never (B-38) |
| `app/Http/Controllers/student/exam/ExamAttemptController.php:30-41` | `exam-attempt:{examId}:questions` | 30 minutes | never (B-39) |
| `app/Livewire/Admin/Student/IndexStudent.php:45`, `app/Livewire/Admin/Student/IndexStudentDataTable.php:25` | `students.classroom_id:{id}` | 60 minutes | on student save or delete (B-40) |

- **B-38 (major)** today: the role row of each user is cached for 8 hours and the method that
  clears it, `EntityResolver::forget` (`app/Services/User/EntityResolver.php:24-27`), is never
  called. Code that reads it keeps stale data: a student moved to another class still sees the
  old class (`app/Livewire/Student/Classroom/Index.php:28`), and the policies decide on the
  cached row (`app/Policies/ExamPolicy.php:92`).
- **B-39 (major)** today: the exam questions shown to students are cached for 30 minutes and
  never cleared when the teacher edits them (no `Cache::forget` anywhere for that key). A
  correction made during the exam reaches students up to 30 minutes later, while grading uses
  the new data at once.
- **B-40 (minor)** today: the class list cache is cleared with the student's new
  `classroom_id` only (`app/Models/Student.php:51-59`). After a move, the old class's list
  still shows the student for up to an hour.
- **B-41 (major)** today: `HasEntity::entity()` ignores the user it is called on and resolves
  the logged-in user instead (`app/Traits/Models/HasEntity.php:17`). `$otherUser->entity()`
  returns the caller's own row. The routed callers pass the logged-in user
  (`app/Http/Controllers/UserController.php:16`,
  `app/Services/Dashboard/Student/StudentDashboardService.php:26`).
  `DashboardController::studentDashboard(User $user)`
  (`app/Http/Controllers/DashboardController.php:12-14`) shows the trap: it takes an arbitrary
  `User` and calls `$user->entity()`, which returns the logged-in user's row, not that user's.
  No route points at it today. Owned by `audit/data.md` D-14.
- **B-42 (minor)** today: a commented-out cache block in `app/Livewire/Student/Classroom/Index.php:46-49`.

## 6. Error handling

- today: `bootstrap/app.php:28-30` leaves exception handling at Laravel's default (log and show
  an error page). There is no `app/Exceptions` directory.
- **B-43 (major)** today: failures are swallowed. Many actions catch every `Throwable` and show
  a message without `report()`, so nothing reaches the log: for example
  `app/Livewire/Student/ExamAttempt.php:96-97`,
  `app/Livewire/Student/ExamAttemptComponent/QuestionCard.php:49-50`,
  `app/Livewire/Admin/Student/AddStudent.php:114-119`. Only two places call `report()`:
  `app/Http/Controllers/Admin/ClassroomController.php:88` (a dead controller, B-3) and
  `app/Livewire/Admin/Student/EditStudent.php:129`. During an exam, a failed answer save is
  invisible to the school.
- **B-44 (minor)** today: `return redirect()->back()` inside a Livewire action
  (`app/Livewire/Student/ExamAttempt.php:97`, `QuestionCard.php:50`) redirects the whole page
  to the previous URL instead of showing an error in place.
- **B-45 (minor)** today: `submitExam` answers a server error with HTTP 403 "Failed to Submit"
  (`app/Http/Controllers/student/exam/ExamAttemptController.php:129-133`), which reads as
  "not allowed" rather than "try again".
- See also B-15 (`dd` in production) and B-27 (OpenAI errors).

## 7. Configuration

- today: the OpenAI key is read from `OPEN_AI_API_KEY` (`config/services.php:16-18`) and
  read once in the service constructor (`app/Services/Grade/OpenAIEmbeddingService.php:18`).
- **B-46 (major)** today: `OPEN_AI_API_KEY` is missing from `.env.example`. A new install
  grades essays with an empty key; the API refuses it and grading crashes (B-27) with no hint
  that the key is missing.
- **B-47 (major)** today: `composer.json:47-48` runs `ide-helper:generate` and
  `ide-helper:models` after every autoload dump, but `barryvdh/laravel-ide-helper` is a dev
  package (`composer.json:21`). `composer install --no-dev`, the usual production install,
  will fail at that step because the commands do not exist. It also rewrites
  `_ide_helper_models.php` on every install (it shows as modified in this worktree).
- **B-48 (minor)** today: `.env.example:4` sets `APP_DEBUG=true` and `:22` sets
  `LOG_LEVEL=debug`. Fine for a developer; a production copy made from it shows stack traces
  to students.
- **B-49 (minor)** today: Redis is documented (`README.md:19`) and `predis/predis` is installed
  (`composer.json:17`), but the template uses the database for cache, queue and sessions
  (`.env.example:31`, `:39`, `:41`) and the Redis client defaults to `phpredis`
  (`config/database.php:146`), not `predis`.
- open: the app time zone is `UTC` unless `APP_TIMEZONE` is set (`config/app.php:68`), and
  `start_at` must be `after:now` (`app/Livewire/ExamAssignment/AssignClasses.php:34`). Do
  teachers enter times in WIB? Recommended answer: set `APP_TIMEZONE=Asia/Jakarta` explicitly
  and test that an exam set for 07:30 WIB opens at 07:30 WIB.

## 8. Logging

- today: logging is Laravel's default `stack` channel (`config/logging.php:21`) writing one
  file (`.env.example:19-20`).
- **B-50 (major)** today: the application writes no log lines of its own: no `Log::` or
  `logger()` call exists in `app/`. Starting, saving and submitting an exam, grading runs, OpenAI
  calls and their cost, and admin imports leave no trace. Combined with B-43, a failure during
  an exam cannot be investigated afterwards.
- recommended: log one line per exam event (start, submit, auto-close, grading start and end,
  OpenAI call with token count) with the ids involved and no answer text. Reason: B-43, B-50,
  and cost control (B-36). Cost: small, one helper and a channel.

## 9. Test coverage per area

today: 9 test files. Factories exist for 14 models (`database/factories/`), and tests run on
in-memory SQLite (`phpunit.xml:26-27`).

| Area | Tests | Files |
|---|---|---|
| Framework smoke | 2: root redirects to login, all migrations run | `tests/Feature/ExampleTest.php:16`, `:26` |
| UI components (m2) | 77, Blade rendering only | `tests/Feature/UiActionComponentsTest.php`, `UiDisplayComponentsTest.php`, `UiExamComponentsTest.php`, `UiFormComponentsTest.php`, `UiGalleryTest.php`, `UiOverlayComponentsTest.php`, `UiStructureComponentsTest.php` |
| Placeholder | 1: `true is true` | `tests/Unit/ExampleTest.php:12` |
| Login, logout, password change | 0 | none |
| Role middleware, policies, Livewire authorization | 0 | none |
| Admin: students, teachers, classrooms, import and export | 0 | none |
| Exam creation, question editor, assigning, publishing | 0 | none |
| Student attempt: start, autosave, submit, time limit | 0 | none |
| Grading: multiple choice, essay scoring, OpenAI client | 0 | none |
| Student dashboard and results | 0 | none |

- **B-51 (major)** today: no test covers any business behaviour. `CorrectionService`, the only
  place that produces grades, has none; the bugs B-27, B-29 and B-30 would each show up in a
  three-line test with `Http::fake()`.
- must: before any refactor of an area starts, that area has feature tests for its current
  behaviour (ARD record 8). First in order: grading (pure logic, OpenAI faked), the attempt
  (start, save, submit, time limit), then authorization of every route and Livewire action.

## 10. Dependencies

Versions are those in `composer.lock` and `package-lock.json`. No audit tool was run.

| Package | Declared | Locked | State |
|---|---|---|---|
| `laravel/framework` | `^13.0` (`composer.json:13`) | v13.45.0 | current major |
| `livewire/livewire` | `^3.6` (`composer.json:15`) | v3.8.13 | used everywhere; see open question |
| `maatwebsite/excel` | `^3.1` (`composer.json:16`) | 3.1.70 | used (`app/Imports`, `app/Exports`) |
| `predis/predis` | `^3.4` (`composer.json:17`) | v3.8.0 | not used by the default config (B-49) |
| `laravel/sail` (dev) | `^1.26` (`composer.json:26`) | v1.71.0 | unused: no `docker-compose.yml` or `compose.yaml` in the repo |
| `tailwindcss` | `^3.4.17` (`package.json:14`) | 3.4.17 | used; Tailwind 4 is the current major |
| `vite` | `^6.0.11` (`package.json:15`) | 6.3.5 | used; Vite 7 is the current major |
| `laravel-vite-plugin` | `^1.2.0` (`package.json:12`) | 1.3.0 | used; tied to the Vite major |
| `axios` | `^1.7.4` (`package.json:10`) | | effectively unused: only set up in `resources/js/bootstrap.js:1-4`; all requests use `fetch` (`resources/js/exam-attempt.js:226`, `resources/js/question-editor.js:277`) |
| `alpinejs` | `^3.15.8` (`package.json:19`) | 3.15.8 | imported separately (`resources/js/exam-attempt-app.js:1`, `resources/js/question-editor-app.js:1`) although Livewire ships its own Alpine; see `audit/frontend.md` |
| `chart.js`, `katex`, `lucide`, `quill`, `@fontsource-variable/instrument-sans` | `package.json:18-23` | | used (`resources/js/app.js:4-8`, `resources/css/tokens.css`) |

- **B-52 (minor)** today: unused packages `laravel/sail` (`composer.json:26`), `predis/predis`
  (`composer.json:17`) and `axios` (`package.json:10`). recommended: remove them after the
  owner confirms Redis is not planned. Cost: minutes.
- **B-53 (minor)** today: `composer.json:76` allows the Pest plugin, but Pest is not installed
  and tests use PHPUnit 12 (`composer.json:29`). `composer.json:3-5` still carries the skeleton
  name and description (`laravel/laravel`, "The skeleton application...").
- **B-54 (minor)** today: Tailwind 3 and Vite 6 are one major behind. recommended: stay on them
  until m4 (front-end structure); upgrade then in one step. Reason: Tailwind 4 changes the
  configuration format and the m2 tokens were just built on 3. Cost: a day, plus a visual check
  of every page.
- open: Livewire 3 on Laravel 13. Recommended answer: check whether Livewire 4 is released and
  supported before m4 starts, and plan the upgrade inside m4 rather than separately; until
  then stay on 3.x.
- open: PHP version. `composer.json:12` allows `^8.3`, the README says 8.3, the project
  guidelines say the app runs on 8.4. Recommended answer: require `^8.4` to match the server.

## 11. Root README is out of date

- **B-55 (minor)** today: `README.md:16-22` lists PHP 8.3, Laravel 11, MySQL 8, Redis 7 and
  Livewire 3. The code requires Laravel 13 (`composer.json:13`, locked v13.45.0), the
  environment template defaults to SQLite and uses no Redis (`.env.example:24`, `:31`, `:39`,
  `:41`), and the app runs on PHP 8.4. A new developer following the README installs the wrong
  stack. Rewriting it is out of scope for d1 (spec rule 6); recommended as a small task after
  the TRD fixes the versions.

## Summary by severity

| Severity | Findings |
|---|---|
| critical | B-7, B-11, B-14, B-16, B-25 |
| major | B-5, B-10, B-12, B-13, B-15, B-17, B-18, B-19, B-20, B-22, B-26, B-27, B-28, B-29, B-30, B-31, B-38, B-39, B-41, B-43, B-46, B-47, B-50, B-51 |
| minor | B-1, B-2, B-3, B-4, B-6, B-8, B-9, B-21, B-23, B-24, B-32, B-33, B-34, B-35, B-36, B-37, B-40, B-42, B-44, B-45, B-48, B-49, B-52, B-53, B-54, B-55 |
