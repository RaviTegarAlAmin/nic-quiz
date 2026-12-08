# ERD: NIC-Quiz data model

The tables and relations today, what is wrong with them, the target model, and the steps from
one to the other (T026). `erd.html` draws the same tables in two views, Today and Target;
`erd-today.png` and `erd-target.png` are pictures of those views.

## How to read this

- Each sentence is **today** (cited), **must** (requirement), **recommended** (reason and
  cost) or **open** (question with a recommended answer).
- `D-n` cites `audit/data.md`, `A-n` `audit/auth.md`, `B-n` `audit/backend.md`; job ids
  (`S-1`, `AD-5`) and `Q-n` without a file cite `PRD.md`. Terms (primary key, foreign key,
  index, soft delete, embedding) are explained in `audit/data.md`, "How to read this".
- *ERD* (entity relationship diagram): a picture of the tables and the lines between them.
- *Cardinality*: how many rows sit at each end of a line. "One to many" means one classroom
  row, many student rows. "Zero or one" means the row may be missing.
- *Role*: student, teacher or admin. A homeroom teacher is a teacher linked to a class, not a
  role (PRD, "2. Roles").
- The framework tables (`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`,
  `job_batches`, `failed_jobs`) are not drawn and do not change.

## 1. Today

**today**: 17 tables are drawn. Their columns, keys and sources are in `audit/data.md`,
"Tables as the migrations leave them"; which model relations work is in "Model relations and
whether the schema supports them". In short:

| Table | Holds | Points at (foreign key) |
|---|---|---|
| `users` | login account: name, e-mail, password | - |
| `students` | one student: name, NIS, gender, birth date, address | `users`, `classrooms` (may be empty) |
| `teachers` | one teacher: name, NIP, gender, birth date, address | `users` |
| `admins` | one admin: name, gender, birth date, address | `users` |
| `classrooms` | a class: grade 7 to 9, name, capacity | `teachers` as homeroom teacher (may be empty) |
| `courses` | a subject: name, code | - |
| `teachings` | a teacher teaches a subject to a class | `courses`, `teachers`, `classrooms` |
| `periods` | a time slot in the school week | - |
| `schedules` | a teaching placed in a period | `teachings`, `periods` |
| `exams` | an exam a teacher wrote for a subject | `teachers`, `courses` |
| `questions` | a question of an exam, with the reference answer | `exams`, `teachers` |
| `options` | a choice of a multiple-choice question | `questions` |
| `exam_assignments` | an exam given to one teaching (one class) in a time window | `exams`, `teachings` |
| `exam_takers` | one student's attempt at one assignment | `exam_assignments`, `students` |
| `answers` | a student's answer to one question, with its score | `exam_takers`, `questions` |
| `embeddings` | meant for the vector of an answer; never written (D-12) | `answers` |
| `grades` | the total score of one attempt | `exam_takers` (one per attempt) |

- **today**: A person is a `users` row plus one row in `students`, `teachers` or `admins`,
  each with its own `user_id` (`database/migrations/2025_07_10_062921_create_students_table.php:20`,
  `2025_07_10_062928_create_teachers_table.php:18`, `2025_07_10_062947_create_admins_table.php:18`).
- **today**: The role is not stored. `EntityResolver` guesses it from which row exists,
  student first, and caches the answer for 8 hours (`app/Services/User/EntityResolver.php:16-17`).
- **today**: Five foreign keys point at a role table, not at `users`: `exam_takers.student_id`
  (`2025_08_16_042853_create_exam_takers_table.php:21`), `teachings.teacher_id`
  (`2025_07_10_063225_create_teachings_table.php:21`), `exams.teacher_id`
  (`2025_07_10_063226_create_exams_table.php:20`), `questions.teacher_id`
  (`2025_07_10_063244_create_questions_table.php:21`) and `classrooms.homeroom_teacher_id`
  (`2026_06_05_014923_adding_homeroom_teacher_id_column_to_classrooms_table.php:16`).
- **today**: Students log in by `students.nis`, teachers by `teachers.nip`, admins by
  `users.email`: three rules in two forms (`app/Http/Controllers/AuthController.php:41-42`, `:88`).

## 2. Problems

The first two columns are **today** (evidence in `audit/data.md` and `audit/auth.md` under
each id, not repeated here); the last column is **must** for the target.

| Finding | Severity | What it means for the model |
|---|---|---|
| D-01 hard deletes cascade into graded results | critical | needs soft deletes above the results and "refuse" foreign keys below them |
| D-02 `nis`, `nip` not unique, not indexed; A-34 | critical | the login identifier needs one unique index |
| D-07 one user can have several role rows; A-31 | major | the role must be one value on the user |
| D-08 `name` and personal fields on four tables; `questions.teacher_id` repeats `exams.teacher_id` | major | each fact lives in one column |
| D-05 eight relations point at nothing | major | the target names every key explicitly |
| D-09 missing unique rules (`teachings`, `exam_assignments`, `options`, `embeddings`, `periods`, `courses`) | major | the target adds them |
| D-11 no school year; class membership has no history | major | depends on PRD Q-4 |
| D-12 embeddings not stored; scores are `float` | major | store vectors with the model name; scores as decimals |
| D-14 model code reads the logged-in user; A-29, A-30 stale role cache | major | a role column removes the guess and its cache |
| D-03 random NIS from 1000 values | major | the form, not the schema; the unique index makes a clash fail loudly |
| D-10 missing indexes; D-15 migration hygiene; D-16 factories | minor | handled in the steps of section 4 |

## 3. Target

### 3.1 Roles on one `users` table

- **must**: Every person is one `users` row with a `role` column (`student`, `teacher`,
  `admin`). There is no second row that says who the person is (owner's direction, D-07).
- **must**: One login identifier rule: the column `users.login_id`, unique, holds the NIS for
  a student, the NIP for a teacher and a chosen name for an admin. Login looks up this one
  column (D-02, A-34).
- **must**: `name`, `gender`, `born_date` and `address` live once, on `users` (D-08).
- **must**: `users.email` becomes optional and is no longer generated (D-08, A-8).

### 3.2 Where the role-only fields go

- **today**: Besides the shared fields, the role tables hold only the NIS, the NIP and a
  student's class (`students.classroom_id`, `2025_07_10_062921_create_students_table.php:21-24`;
  `teachers.nip`, `2025_07_10_062928_create_teachers_table.php:21`). A teacher's homeroom class
  is stored on `classrooms` (`2026_06_05_014923_adding_homeroom_teacher_id_column_to_classrooms_table.php:16`).
- **must**: With 3.1, NIS and NIP become `login_id`, so a student's class is the only
  role-only fact left to place.

| | A. Nullable columns on `users` | B. One profile table per role |
|---|---|---|
| Shape | `users` holds everything; class membership is `enrollments` (Q-4) or one nullable `users.classroom_id` | `users` plus `students(id, user_id unique, classroom_id)` and `teachers(id, user_id unique)`; `admins` goes |
| Foreign keys | the five keys in section 1 point at `users.id` | the five keys stay as they are |
| Database guards | cannot check that `exam_takers.student_id` is a student; code must | the key itself guarantees a student or a teacher |
| Ids per person | one | two (user id and student or teacher id), as today |
| Can disagree | nothing | `users.role` and the profile row (a teacher with a `students` row) |
| Code changes | relations on `ExamTaker`, `Teaching`, `Exam`, `Classroom` point at `User`; `Student`, `Teacher`, `Admin` models, `HasEntity` and `EntityResolver` go; every query by student or teacher id uses the user id | `Admin` model goes; reads of `$student->name` and the personal fields become `$student->user->name`; `HasEntity` and `EntityResolver` go; ids are converted between user and profile as today |
| Size | **today**: 40 files mention `student_id` or `teacher_id` (`grep -rlE "student_id\|teacher_id" app resources/views database/seeders database/factories`) | fewer key changes; every page that shows a student's or teacher's name changes |

- **recommended**: Option A. The profile tables would hold one column for students and none
  for teachers, so they keep two ids per person for almost no data, and two ids per person
  are where D-05, D-07 and A-31 come from. It is also the owner's direction. Cost: the five
  foreign keys move (section 4, steps 1 to 4), about 40 files change, and code must check the
  role whenever it stores a user id as a student or a teacher (a policy rule per form).
- **recommended**: Keep class membership in `enrollments` (one row per student per school
  year), assuming the recommended answer to Q-4. If the owner answers no, `users.classroom_id`
  (nullable, students only) replaces it.

### 3.3 Target tables

**recommended**: 16 tables. `students`, `teachers` and `admins` are removed. Marks: **new**,
**changed**, **same**. *UQ* is a unique rule; *SD* adds `deleted_at` (soft delete); *refuse*
means the foreign key is `restrictOnDelete` (the database refuses a delete that would take
results with it).

| Table | Mark | Columns (keys) | Change and reason |
|---|---|---|---|
| `users` | changed | id PK, role, login_id UQ, name, email UQ null, email_verified_at, password, must_change_password, gender, born_date, address, remember_token, timestamps, deleted_at | role, login_id, personal fields (3.1); `must_change_password` for A-4; SD (D-01) |
| `academic_years` | new | id PK, name UQ, starts_on, ends_on, is_current, timestamps | school year (D-11, Q-4) |
| `enrollments` | new | id PK, student_id FK users, classroom_id FK, academic_year_id FK, timestamps; UQ (student_id, academic_year_id) | a student is in one class per school year (D-11) |
| `classrooms` | changed | id PK, homeroom_teacher_id FK users null, grade, name UQ, capacity, timestamps, deleted_at | homeroom key to `users`; SD |
| `courses` | changed | id PK, name UQ, code UQ null, timestamps, deleted_at | UQ (D-09); SD |
| `teachings` | changed | id PK, course_id FK, teacher_id FK users, classroom_id FK, timestamps; UQ (course_id, teacher_id, classroom_id) | key to `users`; UQ (D-09, Q-11) |
| `periods` | changed | id PK, day, start_at, duration, type, code, timestamps; UQ (day, start_at) | UQ (D-09) |
| `schedules` | same | id PK, teaching_id FK, period_id FK, timestamps; UQ (teaching_id, period_id) | - |
| `exams` | changed | id PK, teacher_id FK users, course_id FK, title, timestamps, deleted_at | key to `users`; SD |
| `questions` | changed | id PK, exam_id FK, question, question_delta, type, weight, ref_answer, ref_answer_embed, ref_answer_embed_model, is_rich_text, timestamps, deleted_at | `teacher_id` dropped (D-08); embedding model name (D-12); SD |
| `options` | changed | id PK, question_id FK, label, option, timestamps; UQ (question_id, label) | UQ (D-09) |
| `exam_assignments` | changed | id PK, exam_id FK, teaching_id FK, start_at, end_at, duration, status, published, results_released_at, timestamps, deleted_at; UQ (exam_id, teaching_id) | UQ (D-09); release step (T-14, Q-6); SD |
| `exam_takers` | changed | id PK, exam_assignment_id FK refuse, student_id FK users refuse, start_at, finished_at, duration_used, status, last_active_at, ip_address, timestamps; UQ (exam_assignment_id, student_id) | key to `users`; refuse (D-01) |
| `answers` | changed | id PK, exam_taker_id FK refuse, question_id FK refuse, answer, score decimal(5,2), marked, timestamps; UQ (exam_taker_id, question_id) | refuse (D-01); decimal (D-12) |
| `embeddings` | changed | id PK, answer_id FK UQ, answer_embedding, similarity_score, model, timestamps | one per answer (D-09); model name (D-12) |
| `grades` | changed | id PK, exam_taker_id FK UQ refuse, exam_score decimal(5,2), feedback text, timestamps | refuse (D-01); decimal (D-12); longer feedback (D-15) |

**recommended** relations (all "one to many" unless noted): a user (student) has many
enrollments and exam_takers; a user (teacher) has many teachings and exams; a classroom has
zero or one homeroom teacher (a user); an academic year and a classroom have many
enrollments; a course has many teachings and exams; a classroom has many teachings; a teaching
has many schedules and exam_assignments; a period has many schedules; an exam has many
questions and exam_assignments; a question has many options and answers; an exam_assignment has
many exam_takers; an exam_taker has many answers and zero or one grade; an answer has zero or
one embedding.

## 4. Migration path

**recommended**: Five steps, each its own release, so each can be checked before the next.
Option A is assumed. "Risk" is what can go wrong in that step.

| Step | What happens | Risk | Check before the next step |
|---|---|---|---|
| 0. Prepare | Tests for login per role and role pages (PRD, "6. How success is checked"); complete the factories (D-16); back up the database; the owner runs read-only checks for duplicate `nis`, `nip`, `email` and for users with two role rows | low; finding duplicates needs the owner's database | every duplicate has an owner decision |
| 1. Add | New nullable columns on `users` (role, login_id, personal fields, must_change_password); new tables `academic_years`, `enrollments`; new nullable key columns `exam_takers.student_user_id`, `teachings.teacher_user_id`, `exams.teacher_user_id`, `classrooms.homeroom_user_id` | low; only adds, the app does not read them yet | migration runs on a copy of production |
| 2. Copy | A migration fills `role` from the existing role row, `login_id` from NIS, NIP or e-mail, `name` and personal fields from the role row (the copy the app shows today, `app/Models/User.php:58`), one `enrollments` row per student with a class, and each new key column by joining through the role table. Then: `login_id` unique, `role` not null | medium; a user with two role rows or a duplicate identifier stops the migration (it must throw, never guess); wrong copies of `name` show on every page | row counts match: users with a role = students + teachers + admins; every new key filled where the old one is |
| 3. Switch | The code reads and writes only the new columns: login by `login_id`, middleware by `role`, relations to `User` with explicit keys, forms write one `users` row. For one release the forms also keep writing the old columns, so the code can be rolled back. Clear the cached role models (`user:{id}:entity`) | high; about 40 files change; a missed query still uses a student id against a user id and returns another person's data | the step 0 tests pass; a teacher sees only their own exams |
| 4. Drop | Drop the old key columns and rename the new ones to the old names (`student_user_id` to `student_id`, and so on), with the model keys in the same release; drop `questions.teacher_id`; drop `students`, `teachers`, `admins`; drop the old copy writes | high; not reversible: the dropped tables are gone, only the backup brings them back | backup from just before this step restored once on a copy |
| 5. Constrain | Unique rules (D-09), soft deletes and refuse keys (D-01), decimal scores and embedding columns (D-12), indexes (D-10) | medium; an existing duplicate blocks a unique index; soft deletes hide rows only in Eloquent queries, not in raw SQL in `app/Services` (D-01) | duplicate checks of step 0 rerun for each new unique rule |

- **recommended**: Step 5 may run before steps 1 to 4, because it does not touch roles and
  D-01 is critical. Cost: the refuse keys on `exam_takers.student_id` are made twice, once on
  the old key and once on the new one.
- **must**: No step deletes data without a backup taken just before it (workflow approval gate).

## 5. Open questions

- **open** Q-E1: Does every teacher have a NIP? Recommended answer: if not, `login_id` holds a
  school-issued code for those teachers; the rule "one unique identifier per user" stays.
- **open** Q-E2: May one person be a teacher and an admin? Recommended answer: two accounts,
  one per role, so a user keeps exactly one role (PRD, "2. Roles", must).
- **open** Q-E3: Do teachings and the homeroom teacher change per school year? Recommended
  answer: yes, but add `academic_year_id` to `teachings` and `classrooms` only when report cards
  are planned (PRD, "5. Out of scope"); `enrollments` covers Q-4 for now.
- **open**: PRD Q-4 (school year) decides whether `academic_years` and `enrollments` are built;
  see 3.2 for the fallback.
