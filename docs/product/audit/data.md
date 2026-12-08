# Audit: data (tables, models, factories, seeders)

Part B of T024. What the database looks like today, how the models describe it, and what is
wrong with it. Evidence comes from reading `database/migrations`, `app/Models`,
`database/factories`, `database/seeders` and the code that writes to these tables. No database
was queried, no migration was run.

## How to read this

- Every finding has an id (`D-01`, ...), a severity and one or more `file:line` citations.
- Severity: **critical** = security or data loss, **major** = wrong or fragile behaviour,
  **minor** = cleanliness.
- Each statement is marked **today** (what the code does, cited), **must** (a requirement),
  **recommended** (with reason and cost) or **open** (a question for the owner, with a
  recommended answer).
- Terms used below:
  - *Primary key (PK)*: the column that identifies a row, here always `id`.
  - *Foreign key (FK)*: a column that points at a row in another table, with a rule the
    database enforces. *Cascade on delete* means deleting the parent row also deletes the
    child rows. *Null on delete* means the child keeps living and its pointer becomes empty.
  - *Index*: a lookup structure that makes searching a column fast. A *unique index* also
    forbids two rows with the same value.
  - *Soft delete*: a row is marked deleted (a `deleted_at` time) instead of being removed, so
    it can be restored.
  - *Embedding*: a list of numbers (a vector) that the OpenAI API returns for a text; two
    texts with similar meaning get similar vectors. Essay scoring compares these vectors.
  - *Relation*: a method on a model (`belongsTo`, `hasMany`, ...) that tells Laravel which
    column links two tables.

## Summary

- **today**: 24 tables: 8 framework tables (users, sessions, cache, queue) and 16
  application tables. No table has soft deletes (search for `softDeletes` in `database/migrations`
  and `SoftDeletes` in `app` finds nothing).
- **today**: Hard deletes of a classroom, teacher, exam or student cascade through the FKs
  down to answers and grades. Graded exam results can disappear with one click (D-01).
- **today**: The login identifiers `students.nis` and `teachers.nip` have no unique index and
  no index at all, and new students get a random NIS out of 1000 values (D-02, D-03).
- **today**: Eight model relations point at columns or tables that do not exist (D-05).
- **today**: Embeddings are not stored. The `embeddings` table and `questions.ref_answer_embed`
  column exist but no code writes or reads them; every grading run calls OpenAI again (D-12).
- **today**: `name` lives on `users` and again on `students`, `teachers` and `admins`; the
  e-mail of students and teachers is generated and carries no meaning (D-08).

## Tables as the migrations leave them

All migrations applied in file order. FK columns made with `foreignIdFor(...)->constrained()`
get an FK constraint; Laravel adds no separate index for them. MySQL (InnoDB) creates an index
for every FK by itself; SQLite does not. The default connection in config is `sqlite`
(`config/database.php:19`); which engine production uses is an open question (Q-1).

### Framework tables

| Table | Columns | Keys and indexes | Source |
|---|---|---|---|
| `users` | id, name, email, email_verified_at null, password, remember_token, timestamps | PK id; unique email | `database/migrations/0001_01_01_000000_create_users_table.php:14-21` |
| `password_reset_tokens` | email, token, created_at null | PK email | `0001_01_01_000000_create_users_table.php:24-27` |
| `sessions` | id (string), user_id null, ip_address(45) null, user_agent null, payload, last_activity | PK id; index user_id; index last_activity; **no FK** on user_id (Laravel default) | `0001_01_01_000000_create_users_table.php:30-36` |
| `cache`, `cache_locks` | key, value / owner, expiration | PK key | `0001_01_01_000001_create_cache_table.php:14-23` |
| `jobs` | id, queue, payload, attempts, reserved_at null, available_at, created_at | PK id; index queue | `0001_01_01_000002_create_jobs_table.php:14-21` |
| `job_batches` | id (string), name, counters, failed_job_ids, options, cancelled_at, created_at, finished_at | PK id | `0001_01_01_000002_create_jobs_table.php:24-34` |
| `failed_jobs` | id, uuid, connection, queue, payload, exception, failed_at | PK id; unique uuid | `0001_01_01_000002_create_jobs_table.php:37-44` |

### Application tables

Migration file names are shortened to their timestamp prefix; all live in `database/migrations/`.

**`classrooms`**
- Columns: id, `homeroom_teacher_id` null, `grade` enum('7','8','9') not null, `name`,
  `capacity` unsigned tinyint not null, timestamps.
- Keys: PK id; unique `name`; FK `homeroom_teacher_id` -> `teachers.id` null on delete.
- Source: `2025_07_10_062920...:14-19`, `2026_01_30_042307...:14-17`,
  `2026_06_05_014923...:16`.

**`students`**
- Columns: id, `user_id`, `classroom_id` null, `name`, `nis` string, `gender`
  enum('Laki-Laki','Perempuan'), `born_date` date, `address` string(255), timestamps.
- Keys: PK id; FK `user_id` -> users cascade; FK `classroom_id` -> classrooms null on delete.
  **No unique and no index on `nis`; no unique on `user_id`.**
- Source: `2025_07_10_062921_create_students_table.php:18-29`.

**`teachers`**
- Columns: id, `user_id`, `name`, `nip` string, `gender` enum, `born_date`, `address`,
  timestamps.
- Keys: PK id; FK `user_id` -> users cascade. **No unique and no index on `nip`; no unique on
  `user_id`.**
- Source: `2025_07_10_062928_create_teachers_table.php:16-26`.

**`admins`**
- Columns: id, `user_id`, `name`, `gender` enum, `born_date`, `address`, timestamps.
- Keys: PK id; FK `user_id` -> users cascade. No unique on `user_id`.
- Source: `2025_07_10_062947_create_admins_table.php:16-26`.

**`courses`**
- Columns: id, `name`, `code` string(10) null, timestamps.
- Keys: PK id. No unique on `name` or `code`.
- Source: `2025_07_10_063017...:16-20`, `2026_05_21_235334...:15`.

**`teachings`** (a teacher teaches a course to a classroom)
- Columns: id, `course_id`, `teacher_id`, `classroom_id`, timestamps.
- Keys: PK id; FK all three -> parent, cascade on delete. No unique on the triple.
- Source: `2025_07_10_063225_create_teachings_table.php:18-24`.

**`exams`**
- Columns: id, `teacher_id`, `course_id`, `title` null, timestamps.
- Keys: PK id; FK `teacher_id` cascade; FK `course_id` cascade.
- Source: `2025_07_10_063226_create_exams_table.php:18-26`.

**`questions`**
- Columns: id, `exam_id`, `teacher_id`, `question` text null, `question_delta` json null,
  `type` enum('multiple_choice','essay') null, `weight` unsigned int default 1, `ref_answer`
  text null, `ref_answer_embed` json null, timestamps, `is_rich_text` boolean null default
  false (added last, so it sits after `updated_at`).
- Keys: PK id; FK `exam_id` cascade; FK `teacher_id` cascade.
- Source: `2025_07_10_063244...:18-29`, `2026_03_27_134016...:15`, `2026_03_28_001839...:16`.

**`options`** (choices of a multiple-choice question)
- Columns: id, `question_id`, `label` tinyint null, `option` string null, timestamps.
- Keys: PK id; FK `question_id` cascade. No unique on (`question_id`, `label`).
- Source: `2025_07_30_014159_create_options_table.php:16-22`.

**`exam_assignments`** (an exam given to one teaching, i.e. one class, in a time window)
- Columns: id, `exam_id`, `teaching_id`, `start_at` null, `end_at` null, `duration` unsigned
  int null (minutes), `status` enum('finished','on_hold','not_started','ongoing'), `published`
  boolean default false, timestamps.
- Keys: PK id; FK `exam_id` cascade; FK `teaching_id` cascade. No unique on
  (`exam_id`, `teaching_id`), no index on `status`.
- Source: `2025_08_16_042852_create_exam_assignments_table.php:18-29`; the enum values come
  from `app/Models/ExamAssignment.php:13`.

**`exam_takers`** (one student's attempt at one assignment)
- Columns: id, `exam_assignment_id`, `student_id`, `start_at` not null, `finished_at` null,
  `duration_used` null, `status` enum('ongoing','on_hold','finished','expired'),
  `last_active_at` null, `ip_address` null, timestamps.
- Keys: PK id; FK both cascade; unique (`exam_assignment_id`, `student_id`).
- Source: `2025_08_16_042853_create_exam_takers_table.php:18-32`.

**`answers`**
- Columns: id, `exam_taker_id`, `question_id`, `answer` text null, `score` float null,
  `marked` boolean null, timestamps.
- Keys: PK id; FK both cascade; unique (`exam_taker_id`, `question_id`).
- Source: `2025_08_16_042854_create_answers_table.php:18-29`.

**`embeddings`**
- Columns: id, `answer_id`, `answer_embedding` json null, `similarity_score` float null,
  timestamps.
- Keys: PK id; FK `answer_id` cascade. No unique on `answer_id` although the model says one
  per answer (`app/Models/Answer.php:23-25`).
- Source: `2025_08_16_042855_create_embeddings_table.php:16-23`.

**`grades`** (the total score of one attempt)
- Columns: id, `exam_taker_id`, `exam_score` float not null, `feedback` string(255) null,
  timestamps.
- Keys: PK id; FK `exam_taker_id` cascade; unique `exam_taker_id`.
- Source: `2025_08_16_042856...:18-26`, `2025_10_16_025411...:15`.

**`periods`** (time slots of the school week)
- Columns: id, `day` enum('Senin'..'Sabtu'), `start_at` time, `duration` unsigned int,
  `type` string default 'lecture', `code` string null, timestamps.
- Keys: PK id. No unique on (`day`, `start_at`).
- Source: `2026_06_14_120000_create_periods_table.php:14-22`.

**`schedules`** (a teaching placed in a period; final version)
- Columns: id, `teaching_id`, `period_id`, timestamps.
- Keys: PK id; FK both cascade; unique (`teaching_id`, `period_id`).
- Source: `2026_06_14_120423_drop_and_recreate_scedules_table.php:15-23`. The first version
  (`2026_06_05_015028_create_schedules_table.php:15-24`, with `day`, `start_at`, `duration`,
  `code` and a nullable `teaching_id`) is dropped by it.

## Model relations and whether the schema supports them

"Works" means the column or table the relation needs exists. "Broken" means it does not;
calling the relation returns nothing or raises an SQL error.

| Model:line | Relation | Needs | Status |
|---|---|---|---|
| `User.php:21-34` | student / admin / teacher hasOne | `user_id` on role table | works; nothing stops two rows per user (D-07) |
| `Student.php:22-30` | user, classroom belongsTo | `user_id`, `classroom_id` | works |
| `Student.php:32-35` | grades hasMany Grade | `grades.student_id` | **broken**, column absent; no caller found |
| `Student.php:37-40` | answers hasMany Answer | `answers.student_id` | **broken**, column absent |
| `Student.php:42-45` | examAssignments belongsToMany via `exam_takers` | pivot columns | works |
| `Teacher.php:16-34` | teachings, courses (via teachings), user, questions | | works |
| `Teacher.php:36-39` | homeroomClass hasOne Classroom | `classrooms.teacher_id` | **broken**, column is `homeroom_teacher_id`; no caller found |
| `Admin.php:15-17` | user belongsTo | `user_id` | works |
| `Classroom.php:21-24` | students hasMany | `students.classroom_id` | works |
| `Classroom.php:26-29` | teaching belongsTo Teaching | `classrooms.teaching_id` | **broken**, column absent; should be hasMany teachings |
| `Classroom.php:31-33` | homeroomTeacher belongsTo Teacher | `classrooms.homeroom_teacher_id` (key guessed from the method name) | works; used at `app/Livewire/Student/Classroom/Index.php:40` |
| `Course.php:21-27` | exams, teachings hasMany | | works |
| `Course.php:29-31` | classrooms belongsToMany via `course_classrooms` | table `course_classrooms` | **broken**, table absent; no caller found |
| `Course.php:32-34` | teachers belongsToMany via `teachings` | | works |
| `Teaching.php:15-37` | classroom, teacher, course, examAssignments, exams, schedules | | works |
| `Exam.php:18-26, 34-47` | questions, teacher, course, examAssignments, teachings | | works |
| `Exam.php:29-32` | students belongsToMany via `examtakers` | table `examtakers` with `exam_id` | **broken**, table is `exam_takers` and has no `exam_id` |
| `ExamAssignment.php:20-39` | exam, teaching, examTakers, students | | works |
| `ExamAssignment.php:43-48` | examTakerForStudent hasOne | | works, but reads `auth()` inside a relation (D-14) |
| `ExamTaker.php:19-22` | exam belongsTo Exam | `exam_takers.exam_id` | **broken**, column absent |
| `ExamTaker.php:24-40` | student, examAssignment, answers, grade | | works |
| `Answer.php:19-21` | student belongsTo | `answers.student_id` | **broken**, column absent |
| `Answer.php:23-33` | embedding hasOne, question, examTaker | | works (embedding unused, D-12) |
| `Question.php:23-36` | exam, options, answers | | works; no `teacher()` although `teacher_id` exists |
| `Option.php:14-16` | question | | works |
| `Grade.php:15-17` | examTaker | | works |
| `Embedding.php:9-11` | answer | | works |
| `Schedule.php:11-13` | teaching | | works; no `period()` relation |
| `Period.php:7-10` | (none) | | empty model, no `schedules()` |

## Findings

### D-01 Hard deletes cascade into graded results (critical)
- **today**: No table has soft deletes (no `softDeletes` in any migration, no `SoftDeletes`
  trait in `app/Models`).
- **today**: The FK chain cascades all the way down:
  classroom -> teachings (`2025_07_10_063225_create_teachings_table.php:22`) ->
  exam_assignments (`2025_08_16_042852_create_exam_assignments_table.php:21`) ->
  exam_takers (`2025_08_16_042853_create_exam_takers_table.php:20`) ->
  answers (`2025_08_16_042854_create_answers_table.php:20`) and grades
  (`2025_08_16_042856_create_grades_table.php:20`). Teacher -> exams and questions
  (`2025_07_10_063226_create_exams_table.php:20`, `2025_07_10_063244_create_questions_table.php:21`).
  User -> student (`2025_07_10_062921_create_students_table.php:20`) -> exam_takers
  (`2025_08_16_042853_create_exam_takers_table.php:21`).
- **today**: The app deletes these rows for real:
  `app/Services/Classroom/ClassroomActionService.php:62` (classroom),
  `app/Livewire/Admin/Teacher/DeleteTeacher.php:20` (teacher's user, which cascades to the
  teacher, their exams, questions and every student answer to those questions),
  `app/Livewire/Admin/Student/IndexStudent.php:120` (student),
  `app/Http/Controllers/ExamController.php:122` and `app/Livewire/Exam/EditExam.php:53` (exam),
  `app/Livewire/DataTable.php:30` (assignment),
  `app/Livewire/Question/AddQuestion.php:179` and
  `app/Http/Controllers/teacher/exam/QuestionEditorController.php:114` (question, takes its
  answers with it, so existing grades no longer add up).
- **must**: Deleting a classroom, teacher, student, exam or question never removes graded
  results.
- **recommended**: Soft deletes on `users`, `students`, `teachers`, `classrooms`, `courses`,
  `exams`, `questions`, `exam_assignments`; change FKs below `exam_takers` to `restrictOnDelete`
  so the database refuses a delete that would take results with it. Cost: one migration per
  table plus checking every query that should hide deleted rows (Eloquent does that by
  itself; the raw SQL in `app/Services/**` does not).

### D-02 `nis` and `nip` are not unique and not indexed (critical)
- **today**: `students.nis` is a plain string (`2025_07_10_062921_create_students_table.php:24`)
  and `teachers.nip` too (`2025_07_10_062928_create_teachers_table.php:21`). No unique, no
  index.
- **today**: Login looks up a user by these columns
  (`app/Http/Controllers/AuthController.php:41-42`) and takes the first match. Two students
  with the same NIS, or a NIS equal to a NIP, means one person can sign in as the other if they
  share a password (every new account gets `password`, `app/Livewire/Admin/Student/AddStudent.php:87`,
  `app/Livewire/Admin/Teacher/AddTeacher.php:40`).
- **today**: The NIP has a form-level unique rule (`app/Livewire/Admin/Teacher/AddTeacher.php:23`,
  `app/Livewire/Admin/Teacher/EditTeacher.php:36`); the NIS has none.
- **today**: Without an index, each login reads the whole `students` and `teachers` table.
- **must**: One login identifier maps to exactly one user.
- **recommended**: Unique index on `students.nis` and `teachers.nip` (or on one identifier
  column on `users`, see the ERD); a `unique:students,nis` rule in the student form. Cost:
  small, but existing duplicates must be found and fixed before the index can be added.

### D-03 New students get a random NIS and e-mail from 1000 values (major)
- **today**: `$rand = fake()->numberBetween(1, 1000)` (`app/Livewire/Admin/Student/AddStudent.php:78`)
  builds both the e-mail `student{$rand}@nic.com` (line 86) and the NIS `202600{$rand}`
  (line 99). The admin cannot type the real NIS.
- **today**: `users.email` is unique (`0001_01_01_000000_create_users_table.php:17`), so once
  about 40 students exist a clash becomes likely and the insert fails with a database error;
  the NIS itself can repeat silently (D-02). `fake()` is a test-data helper (Faker), not meant
  for production.
- **recommended**: The admin enters the real NIS; validate it as unique; derive nothing from a
  random number. Cost: form field, rule, and a fix for already created students.

### D-04 `ProductionSeeder` and `ClassroomSeeder` cannot insert a classroom (major)
- **today**: `classrooms.grade` and `classrooms.capacity` are NOT NULL with no default
  (`2026_01_30_042307_add_level_and_capacity_to_classrooms_table.php:14-15`).
- **today**: `database/seeders/ProductionSeeder.php:57-60` creates a classroom with `name` and
  `capacity` only; `database/seeders/ClassroomSeeder.php:21-22` passes `name` only and
  `database/factories/ClassroomFactory.php:19-20` returns an empty array. With `strict => true`
  (`config/database.php:58`) MySQL rejects these inserts.
- **recommended**: Give `ClassroomFactory` real defaults and pass `grade` in both seeders.
  Cost: small.

### D-05 Eight model relations point at nothing (major)
- **today**: See the table above: `Student.php:32-35`, `Student.php:37-40`,
  `Teacher.php:36-39`, `Classroom.php:26-29`, `Course.php:29-31`,
  `Exam.php:29-32`, `ExamTaker.php:19-22`, `Answer.php:19-21`.
- **today**: `Teacher::homeroomClass` (`app/Models/Teacher.php:36-39`) is `hasOne(Classroom::class)`
  without a key, so it looks for `classrooms.teacher_id`; the column is `homeroom_teacher_id`.
  Its counterpart `Classroom::homeroomTeacher` (`app/Models/Classroom.php:31-33`) works: a
  `belongsTo` without a key takes the key from the method name, `homeroom_teacher_id`
  (`vendor/laravel/framework/src/Illuminate/Database/Eloquent/Concerns/HasRelationships.php:376`),
  so the eager load at `app/Livewire/Student/Classroom/Index.php:40` is fine.
- **today**: `app/Services/Student/StudentQueryService.php:27` queries
  `students.homeroom_teacher_id`, a column that does not exist; calling it raises an SQL error.
- **recommended**: Give `Teacher::homeroomClass` the explicit key
  (`hasOne(Classroom::class, 'homeroom_teacher_id')`), turn `Classroom::teaching` into `hasMany(Teaching::class)`, and delete the others or rebuild
  them as `hasManyThrough`. Cost: small; a model test per relation catches it next time.

### D-06 Mass-assignment lists disagree with the columns (major)
- **today**: `Teaching::$fillable = ['day', 'clock']` (`app/Models/Teaching.php:13`); neither
  column exists, and `course_id`, `teacher_id`, `classroom_id` are not fillable. So
  `Teaching::create([...])` in `database/seeders/TeacherTestDataSeeder.php:82-86` drops all
  three keys and the insert fails. `TeachingSeeder` works only because it uses
  `Teaching::insert`, which skips the list (`database/seeders/TeachingSeeder.php:41`).
- **today**: `Grade::$fillable = ['score', 'feedback']` (`app/Models/Grade.php:13`); the
  column is `exam_score` and `exam_taker_id` is missing. Grading works only because it uses
  `Grade::upsert` (`app/Services/Grade/CorrectionService.php:198-202`), which skips the list.
- **today**: `Embedding` has no `$fillable` or `$guarded` (`app/Models/Embedding.php:7-12`);
  `Schedule` has `$guarded = []`, everything fillable (`app/Models/Schedule.php:9`).
- **today**: `Question::$fillable` leaves out `ref_answer_embed` (`app/Models/Question.php:16`)
  while `database/factories/QuestionFactory.php:28` sets it.
- **recommended**: Align each list with the columns, and turn on
  `Model::preventSilentlyDiscardingAttributes()` outside production so such drift fails
  loudly (no `shouldBeStrict` or similar call exists in `app/`). Cost: small.

### D-07 One user can have several role rows (major)
- **today**: `user_id` on `students`, `teachers` and `admins` has no unique index
  (`2025_07_10_062921...:20`, `2025_07_10_062928...:18`, `2025_07_10_062947...:18`).
- **today**: The role is decided by which row exists first: student, then teacher, then admin
  (`app/Services/User/EntityResolver.php:17`), and the result is cached for 8 hours
  (`app/Services/User/EntityResolver.php:16`). A user with a student and a teacher row is
  treated as a student.
- **today**: `AddTeacher` uses `User::updateOrCreate` on the e-mail derived from the NIP
  (`app/Livewire/Admin/Teacher/AddTeacher.php:36-37`), so it can attach a new teacher row to
  an existing user.
- **recommended**: Unique `user_id` on each role table now; the target model in the ERD keeps
  one `role` column on `users`. Cost: small migration once duplicates are checked.

### D-08 Duplicated columns: name, e-mail, personal data (major)
- **today**: `name` is on `users` (`0001_01_01_000000_create_users_table.php:16`) and again on
  `students` (`2025_07_10_062921...:23`), `teachers` (`2025_07_10_062928...:20`) and `admins`
  (`2025_07_10_062947...:20`). Writers copy it by hand
  (`app/Livewire/Admin/Student/AddStudent.php:85,91`, `app/Livewire/Admin/Teacher/AddTeacher.php:39,46`);
  the app shows the role-table copy (`app/Models/User.php:58`).
- **today**: `gender`, `born_date`, `address` are repeated on all three role tables.
- **today**: The e-mail of students and teachers is generated
  (`app/Livewire/Admin/Student/AddStudent.php:86`; `nip@mtsnic.com` at
  `app/Livewire/Admin/Teacher/AddTeacher.php:37`), so it is a second copy of the identifier,
  not a way to reach the person. Password reset by e-mail (`password_reset_tokens`) cannot work
  for them.
- **today**: `questions.teacher_id` (`2025_07_10_063244_create_questions_table.php:21`)
  repeats `exams.teacher_id` (`2025_07_10_063226_create_exams_table.php:20`).
- **today**: `exam_assignments.status` (`2025_08_16_042852...:26`) is stored next to
  `start_at`/`end_at` that already define it; `exam_takers.duration_used` repeats
  `finished_at - start_at`.
- **recommended**: Keep `name` and personal fields in one place (ERD decides where), drop
  `questions.teacher_id`, derive assignment status from the times or document who updates it.
  Cost: part of the role and schema milestone.

### D-09 Missing unique rules beyond nis and nip (major)
- **today**: No unique on `teachings(teacher_id, course_id, classroom_id)`
  (`2025_07_10_063225_create_teachings_table.php:20-22`); the seeder can create duplicates
  because it picks random classrooms per course (`database/seeders/TeachingSeeder.php:28`).
- **today**: No unique on `exam_assignments(exam_id, teaching_id)`
  (`2025_08_16_042852...:20-21`); the same exam can be assigned twice to one class.
- **today**: No unique on `options(question_id, label)` (`2025_07_30_014159...:17-19`); the
  correct answer is stored as a label in `questions.ref_answer`
  (`database/seeders/QuestionSeeder.php:41`), so two options with one label make grading
  ambiguous.
- **today**: No unique on `embeddings.answer_id` (`2025_08_16_042855...:18`) though
  `Answer::embedding` is `hasOne` (`app/Models/Answer.php:24`).
- **today**: No unique on `periods(day, start_at)` (`2026_06_14_120000...:16-17`) or on
  `courses.name` / `courses.code` (`2025_07_10_063017...:18`, `2026_05_21_235334...:15`).
- **recommended**: Add these unique indexes after a duplicate check. Cost: small each.

### D-10 Missing indexes (minor)
- **today**: Columns filtered on with no index: `students.nis`, `teachers.nip` (D-02),
  `exam_assignments.status` and `exam_takers.status` (enums, `2025_08_16_042852...:26`,
  `2025_08_16_042853...:26`), `exam_assignments.start_at`/`end_at`.
- **today**: FK columns have no explicit index. On MySQL the engine adds one per FK; on SQLite
  (the configured default, `config/database.php:19`) they have none.
- **today**: `sessions.user_id` has an index but no FK (`0001_01_01_000000...:32`); that is
  the Laravel default.
- **recommended**: Index `exam_assignments(teaching_id, status)` and
  `exam_takers(student_id, status)` once the backend audit confirms the hot queries. Cost: small.

### D-11 No academic year: class membership has no history (major)
- **today**: A student has one `classroom_id` (`2025_07_10_062921...:21`); a classroom is
  just a unique name (`2026_01_30_042307...:17`) with a grade. There is no school year or
  semester table. Moving a student to grade 8 overwrites grade 7 membership.
- **today**: Exam results stay attached through `exam_takers.student_id`, but the class a
  result belonged to is only reachable through the current `teachings` row, which a deleted
  or reused classroom changes (D-01).
- **open**: Q-2.

### D-12 Embeddings are not stored; the storage that exists is unused (major)
- **today**: Two places were made for vectors, both JSON:
  `questions.ref_answer_embed` (`2025_07_10_063244_create_questions_table.php:27`) for the
  teacher's reference answer, and `embeddings.answer_embedding` plus `similarity_score`
  (`2025_08_16_042855_create_embeddings_table.php:20-21`) for each student answer.
- **today**: No code in `app/` reads or writes `ref_answer_embed`, `answer_embedding`,
  `similarity_score` or the `Embedding` model (search of `app/`, `resources/views`, `routes`).
  Only test data touches them: `database/factories/QuestionFactory.php:28`,
  `database/seeders/ExamTest001Seeder.php:97`.
- **today**: Grading sends the reference answer and every essay answer of a question to
  OpenAI on each run (`app/Services/Grade/CorrectionService.php:226-237`), keeps the vectors
  in memory, and writes only the final `answers.score` and `grades.exam_score`
  (`app/Services/Grade/CorrectionService.php:189-202`). A re-grade pays for the same vectors
  again, and the similarity that produced a score is not kept, so a score cannot be explained
  later.
- **today**: `answers.score` and `grades.exam_score` are `float`
  (`2025_08_16_042854...:24`, `2025_08_16_042856...:22`); the code rounds to 2 decimals
  (`app/Services/Grade/CorrectionService.php:113`).
- **recommended**: Store the reference vector when the reference answer is saved (with the
  model name), and the answer vector plus similarity per answer in `embeddings` with a unique
  `answer_id`. JSON is fine at school scale (a class of 32 times a few essays); a vector
  database is not needed. Use `decimal(5,2)` for scores. Cost: one migration, a write in the
  scoring service, invalidation when the answer text changes. The decision belongs in ARD
  "Embedding storage".

### D-13 The `schedules` table was dropped and recreated (major)
- **today**: `2026_06_14_120423_drop_and_recreate_scedules_table.php:15` drops `schedules`
  and recreates it with a different shape (lines 17-23); its `down()` only drops the new
  table (line 32), so a rollback does not bring the old one back.
- **today**: Any rows in the first `schedules` table were lost on the database where this ran.
- **today**: No seeder or factory fills `periods`; `ScheduleService` reads `Period::all()`
  (`app/Services/Schedule/ScheduleService.php:15`). How production got its periods is not in
  the repo.
- **open**: Q-3.

### D-14 Model code that reads the logged-in user (major)
- **today**: `HasEntity::entity()` resolves `auth()->user()`, not `$this`
  (`app/Traits/Models/HasEntity.php:17`). So `$anyUser->isTeacher()` (`app/Models/User.php:43-46`)
  answers for whoever is logged in, not for `$anyUser`.
- **today**: `ExamAssignment::examTakerForStudent()` defaults to `auth()->user()->student`
  inside a relation (`app/Models/ExamAssignment.php:45`); it breaks in a queue job or console
  command where nobody is logged in.
- **today**: The whole role model is cached for 8 hours
  (`app/Services/User/EntityResolver.php:16`); `Student` clears a different cache key on save
  (`app/Models/Student.php:51-59`), so a student moved to another class keeps the old
  `classroom_id` in that cached copy until it expires or is cleared elsewhere.
- **recommended**: Resolve from `$this`; pass the student id explicitly; cache ids, not
  models. Cost: small, but touches login and dashboards.

### D-15 Migration hygiene (minor)
- **today**: `2026_01_30_042307_add_level_and_capacity_to_classrooms_table.php:28` drops
  `level` in `down()`, but `up()` added `grade` (line 14); rollback fails.
- **today**: Enum values are read from model code at migration time
  (`2025_07_10_063244_create_questions_table.php:24` uses `Question::$type`,
  `2025_08_16_042852_create_exam_assignments_table.php:26` uses `ExamAssignment::$status`).
  Changing the model array later changes what a fresh database gets without a migration.
- **today**: `exam_assignments.status` and `exam_takers.status` use different value sets
  (`app/Models/ExamAssignment.php:13` vs `2025_08_16_042853...:26`).
- **today**: `classrooms.grade` is an enum of '7','8','9' (`2026_01_30_042307...:14`); the
  form only checks `required|string` (`app/Livewire/Admin/Classroom/AddClassroom.php:29`), so a
  wrong value reaches the database and fails there.
- **today**: Typos in file names: `scedules`, `colum`.
- **today**: `grades.feedback` is `string` (255 characters) (`2025_08_16_042856...:24`), short
  for written feedback.

### D-16 Factories and seeders are out of step with the schema (minor)
- **today**: Empty factory definitions: `ClassroomFactory.php:19-20`, and likewise
  `CourseFactory`, `TeachingFactory`, `GradeFactory` (each `definition()` at line 17 returns no
  required column). `StudentFactory.php:20-22` and `TeacherFactory.php:21-24` omit `user_id`,
  `name` and (student) `gender`, all NOT NULL.
- **today**: `ExamTakerFactory` exists but `ExamTaker` has no `HasFactory` trait
  (`app/Models/ExamTaker.php:9-11`), so `ExamTaker::factory()` does not exist.
- **today**: `StudentFactory.php:20` draws `nis` from a range without `unique()`.
- **today**: `database/seeders/ExamTest001Seeder.php:45` writes status `'finished   '` (with
  spaces), not an enum value.
- **today**: `ProductionSeeder` reads passwords with `env()` (`database/seeders/ProductionSeeder.php:27,44,66`);
  if config is cached and these values come only from the `.env` file (not from the real
  process environment), `env()` returns null and the account gets the hash of an empty string.
- **today**: `Classroom::scopemaleStudents` / `scopefemaleStudents` (`app/Models/Classroom.php:36-44`)
  are named as query scopes but count a loaded collection; called as scopes they return an
  integer instead of a query.
- **recommended**: Complete the factories before the schema refactor, because tests for the
  refactor will depend on them. Cost: small.

## Open questions for the owner

- **Q-1 open**: Which database engine runs in production (MySQL, MariaDB, SQLite)? It decides
  whether FK columns are indexed today (D-10). Recommended answer: MySQL 8; state it in the
  deployment docs.
- **Q-2 open**: Must results and class membership be kept per school year (grade 7, then 8,
  then 9)? Recommended answer: yes; add an academic year table and a student-in-class table
  per year in the schema milestone, because report cards need the class of that year.
- **Q-3 open**: Did the production database have rows in the old `schedules` table before
  `2026_06_14_120423` ran, and how are `periods` filled there? Recommended answer: check the
  production backup once; add a seeder for the school's period grid so new installs match.
- **Q-4 open**: May one class have two teachers for the same course (team teaching)?
  Recommended answer: no; add the unique on `teachings` (D-09).
