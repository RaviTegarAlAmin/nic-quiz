# PRD: NIC-Quiz

Who uses NIC-Quiz, what each role must be able to do, what works today, and what the owner
still has to decide (T025). Evidence is cited from the four audit files.

## How to read this

- Each sentence is **today** (cited), **must** (requirement), **recommended** (reason and
  cost) or **open** (question with a recommended answer).
- Job status is a **today** statement: **works** (no audit finding against it), **defects**
  (works, but a finding makes it wrong or unsafe), **missing** (no page or action does it).
- `A-n` cites `audit/auth.md`, `D-n` `audit/data.md`, `B-n` `audit/backend.md`, `F-n`
  `audit/frontend.md`. **New** marks a gap no audit lists, with its `file:line`.
- Terms: **NIS** and **NIP** are the student and teacher numbers used to log in. A **homeroom
  teacher** (*wali kelas*) is responsible for one class. An **exam assignment** is one exam
  given to one class with a time window; an **attempt** is one student sitting it. **Essay
  scoring** compares an *embedding* (numbers OpenAI returns for the meaning of a text) of the
  answer with one of the teacher's reference answer. **KKM** is a subject's pass mark.

## 1. Context

- **today**: NIC-Quiz runs exams for one SMP (junior secondary school, grades 7 to 9): classes
  with a grade, subjects, teachers per class and subject, and a weekly timetable (`data.md`). Teachers write multiple-choice and essay questions
  and the app scores them (`backend.md` section 2).
- **today**: There is no school year; a student belongs to one class only (D-11).

## 2. Roles

| Role | Logs in with | Today |
|---|---|---|
| Student | NIS at `/login` | own `students` table, `student` middleware (`auth.md` sections 1 and 4) |
| Teacher | NIP at `/login` | own `teachers` table, `teacher` middleware |
| Homeroom teacher | NIP, as a teacher | not a role: a teacher linked to a class (`classrooms.homeroom_teacher_id`); no page of its own (D-05) |
| Admin | e-mail at `/login/admin` | own `admins` table, `admin` middleware |

- **today**: Role checks run on page load but not on later Livewire actions (A-19), and
  teachers are not limited to their own records (A-14 to A-18). Rows below that cite these ids
  are unsafe, not only untidy.
- **must**: One user has exactly one role (D-07). The ERD (T026) decides how roles are stored.

## 3. Jobs per role

### Student

| # | A student can ... | Status | Evidence |
|---|---|---|---|
| S-1 | log in with their NIS | defects | no rate limit, default password `password`, guessable NIS, duplicate NIS (A-1, A-2, A-34, D-02, D-03) |
| S-2 | change their password | defects | login accepts at most 16 characters, change allows 24 (A-3); never forced off the default (A-4) |
| S-3 | get a new password after forgetting it | missing | A-8 |
| S-4 | see the dashboard with active exams and latest scores | defects | new: active exams inner-join `exam_takers` (`app/Services/Dashboard/Student/StudentDashboardService.php:60-67`), created only at start (`StudentExamController.php:89`), hiding unstarted exams; scores ignore release (`StudentDashboardService.php:124-142`, B-20) |
| S-5 | see the exams given to their class | works | `StudentExamController@index`; B-24 is minor |
| S-6 | start an exam only while it is open | defects | unpublished or not-started exams can be started (B-13, A-13); errors show a debug page (B-15) |
| S-7 | answer questions, with answers saved as they go | defects | failed saves are invisible and answers can be lost (F-3, F-4, F-5); question text runs as HTML (F-2) |
| S-8 | see how much time is left, and be stopped when it runs out | defects | clock from the device, no auto-submit, no server limit (F-6, F-7, B-16, B-19) |
| S-9 | submit, after which the attempt is closed | defects | the browser sets the status; answers can change after submit (B-17, B-16) |
| S-10 | see the result of one exam | defects | most of the page is invented data (F-13); shown before grading ends (B-23, `auth.md` Q-3) |
| S-11 | see all their grades | defects | a grade appears the moment the teacher runs scoring, even while the exam is open (B-20); there is no "release results" step (new: `app/Livewire/Student/Grade/Index.php:104-105` only needs a grade row) |
| S-12 | see their class, classmates, teachers and timetable | defects | the page lists every classmate's NIS (new: `resources/views/livewire/student/classroom/index.blade.php:146`), which together with A-2 is a login list |
| S-13 | use the exam page with a keyboard or screen reader | missing | F-31 |
| S-14 | open only their own attempt | defects | the old Livewire attempt page opens any attempt and sends the answer key (A-11, A-12, B-5) |

- **must**: The server decides when an attempt opens and closes and accepts answers only in
  between (`backend.md` section 2, "must").
- **must**: A student sees a score and the reference answers only after the teacher releases
  them (Q-6 below).
- **must**: A student never sees another student's NIS or attempt.

### Teacher

| # | A teacher can ... | Status | Evidence |
|---|---|---|---|
| T-1 | log in with their NIP | defects | A-1, A-2, A-6 |
| T-2 | see a dashboard of their exams and classes | defects | almost all of it is hard-coded (F-24) |
| T-3 | see the classes and students they teach | works | `Classroom\Teacher\ClassroomIndex` limited to own teachings (`auth.md` section 7) |
| T-4 | create an exam for a subject they teach | defects | title must be unique school-wide; the subject is not checked against their teaching (B-6) |
| T-5 | write multiple-choice and essay questions, with formulas | defects | editor trusts `exam_id` and `teacher_id` from the request (A-17, B-7); any question type accepted (B-9); one-click delete (F-27) |
| T-6 | not change questions once students have started | missing | B-10 |
| T-7 | give an exam to their classes with start, end and duration | defects | can assign any exam to any class (A-15, B-11); the same exam twice to one class (D-09) |
| T-8 | publish an assignment and change its state | defects | any assignment, any status string, one click (A-26, B-12, F-26) |
| T-9 | have exams open and close on time without pressing a button | missing | no scheduler (B-12, B-19) |
| T-10 | change or delete only their own exams | defects | any teacher's exam (A-14, A-18, B-25); a delete removes graded results (D-01) |
| T-11 | score an exam (multiple choice automatic, essays by AI) | defects | runs in the web request, crashes on API errors, a blank essay gets half the points, embeddings land on the wrong student (B-20, B-26 to B-30); any class (A-16) |
| T-12 | read each student's answers | defects | most questions show empty or as raw HTML (F-25) |
| T-13 | correct an essay score by hand | missing | B-22 |
| T-14 | release results to students | missing | new: no field or action exists; see S-11 |
| T-15 | download a class's grades | missing | new: only the admin student and teacher lists export (`app/Exports/admin`) |

- **must**: A teacher reads and changes only their own exams, questions, assignments and the
  results of classes they teach (A-14 to A-18, A-26).
- **must**: Scoring never blocks the teacher's page, and a failed scoring run says so and can
  be retried (B-26 to B-28).
- **must**: The teacher has the last word on every essay score (B-22).

### Homeroom teacher

| # | A homeroom teacher can ... | Status | Evidence |
|---|---|---|---|
| H-1 | see who their homeroom class is | missing | `Teacher::homeroomClass` points at the wrong column (D-05); no page uses it |
| H-2 | see every subject's results for their class | missing | new: no route under `/teacher` reads the homeroom link (`routes/web.php:77-91`) |
| H-3 | set a new password for a student in their class | missing | A-8, `auth.md` Q-1 |

- **open**: Does the school need H-1 to H-3 now? See Q-1 below.

### Admin

| # | An admin can ... | Status | Evidence |
|---|---|---|---|
| AD-1 | log in with e-mail | defects | A-1 |
| AD-2 | see a school overview dashboard | works | `Admin\Dashboard\Main` (`auth.md` section 7) |
| AD-3 | create, edit and delete classes | defects | no admin check on actions (A-19 to A-21, A-23, P16); delete takes results with it (D-01); seeders cannot create a class (D-04) |
| AD-4 | set a class's homeroom teacher | defects | A-22 |
| AD-5 | add, edit, delete and import students | defects | no admin check (A-25); random NIS and e-mail, no real NIS field (D-03); no unique NIS (D-02); default password (A-2); delete removes results (D-01) |
| AD-6 | add, edit, delete and import teachers | defects | no admin check (A-24); six teacher routes end in a server error (B-2); delete removes the teacher's exams and results (D-01) |
| AD-7 | export a class list or the teacher list to Excel | works | `auth.md` section 6, `/admin/download/*` |
| AD-8 | manage subjects, teaching assignments and the timetable | missing | routes exist but every method is empty (B-1); data comes only from seeders |
| AD-9 | set a new password for anyone | missing | A-8 |
| AD-10 | move students to the next grade at the end of a school year, keeping history | missing | D-11 |
| AD-11 | create another admin | missing | new: no page or action creates an admin; only seeders do (`database/seeders/ProductionSeeder.php:31`, `AdminSeeder.php:19`, `AdminTestSeeder.php:26`) |

- **must**: Every admin action checks that the caller is an admin, on every request (A-19,
  P16).
- **must**: Deleting a class, teacher, student, exam or question never removes graded results
  (D-01).
- **must**: The admin enters the real NIS, and the app refuses a duplicate (D-02, D-03).

## 4. Open questions

Each question is **open** unless marked answered. Later documents assume the recommended
answer until the owner says otherwise.

| # | Question | Recommended answer | Source |
|---|---|---|---|
| Q-1 | Does the homeroom teacher get pages of their own? | Yes: class list, the class's results, password reset for its students. Cost: one page and one policy rule. | H-1 to H-3 |
| Q-2 | Who resets a forgotten student password? | Admin and homeroom teacher set a one-time password; the student changes it at next login. Students have no real e-mail. | A-8, `auth.md` Q-1 |
| Q-3 | Does every account keep starting with `password`? | No: a random first password, printed on the class list, changed at first login. | A-2, A-4, `auth.md` Q-2 |
| Q-4 | Are classes and results kept per school year? | Yes: a school year and a "student in class for that year" record. | D-11, `data.md` Q-2 |
| Q-5 | Is `(similarity + 1) / 2` the essay score? | No: the AI score is a suggestion the teacher confirms or changes; a blank answer scores 0. | B-22, B-29, `backend.md` section 3 |
| Q-6 | When does a student see scores and reference answers? | After the assignment has ended and the teacher releases results. | F-13, `frontend.md` Q-F2, `auth.md` Q-3 |
| Q-7 | Which exam page does m3 rebuild? | **Answered** (owner, 2026-12-09, as recommended): the controller page students use, with Alpine.js; the Livewire page and its route are removed. | F-1, `frontend.md` Q-F1, `auth.md` Q-4 |
| Q-8 | Is the pass mark (KKM) set per subject? | Yes, by the admin, per subject. | F-13 (75 is hard-coded) |
| Q-9 | May pages load scripts from a CDN (an outside server)? | No; everything ships with the app. | F-18, F-19, `frontend.md` Q-F3 |
| Q-10 | How does a session outlast a long exam? Duration has no cap (`app/Livewire/ExamAssignment/AssignClasses.php:33`). | Keep 120 minutes, let every autosave extend it, show "your answers are saved"; or cap duration at 120. | `auth.md` section 3, Q-5 |
| Q-11 | May two teachers teach one subject to one class? | No; one teaching per class and subject. | D-09, `data.md` Q-4 |

## 5. Out of scope

**today**: none of these is in the app. **recommended**: keep them out until the owner asks,
as no exam needs them. Cost: the school keeps other tools.

- Parent accounts; report cards (*rapor*) and the e-Rapor export (Q-4 only keeps their data).
- Attendance, homework and learning material.
- Question banks shared between schools; more than one school.
- Proctoring (camera, screen or browser lock).
- Native mobile apps; the web pages work at phone width instead (m3 checks 390 px).
- Replacing embedding scoring with another AI method (Q-5 changes who decides, not the method).

## 6. How success is checked

- **must**: Each "defects" or "missing" job the owner keeps becomes a TRD requirement (T028)
  that names its job id and its check.
- **must**: Before the auth work starts, tests prove: each role reaches only its own pages; a
  teacher gets 403 on another teacher's exam; a student gets 403 on another student's attempt;
  each admin action fails for a non-admin; login is throttled (`auth.md` section 10).
- **must**: Exam life-cycle tests prove: start refused outside the window, answers refused
  after submit or time-up, only finished attempts graded, a blank essay scores 0 (B-13, B-16,
  B-20, B-29). **today**: no business test exists (B-51).
- **must**: A whole class sits one exam at once without lost answers.
  **today**: `classrooms.capacity` exists
  (`database/migrations/2026_01_30_042307_add_level_and_capacity_to_classrooms_table.php:15`);
  values live only in the database. **open**: which size is tested? Recommended answer: the
  TRD uses the largest capacity the school confirms.
- **must**: Every student page passes the m3 render tests at 1440 and 390 px and works by
  keyboard (F-31).
- **recommended**: Change a status in section 3 only when a test or review shows it, so the
  table stays trustworthy. Cost: one read per milestone.
