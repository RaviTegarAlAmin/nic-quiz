# m3-student-pages: every page of every role on the B2 components, with its UI and UX defects fixed

The slug keeps its first name (other documents point to this file). Since 2026-12-09 the
milestone covers student, teacher and admin pages: the owner wants the mockup on all of them
in one milestone. m5 and m6 no longer exist.

## Goal
Every page a student, a teacher or an admin sees is rebuilt from the m2 components and tokens
(`docs/ui/README.md`, mockup `docs/mockups/option-b2-tinta.html`), the front-end defects the
audit found on those pages are fixed on the way, and the views move into the target structure
of `docs/specs/m2-ui-foundation.md`. When the milestone closes, no page uses the old layouts
or the old components. The back end is not touched: the owner's order
(2026-12-09) is the mockup on every page first, back-end milestones after.

## Pages

### Student (T014 to T021, T031)
| Page | Route | View today |
|---|---|---|
| Login (student and teacher) and admin login | `login`, `login.admin` | `auth/loginform.blade.php` and the admin form |
| Dashboard (5 Livewire parts) | `student.dashboard` | `livewire/student/dashboard/*` |
| Exam list | `student.exams.index` | `exam/student.blade.php` |
| **Exam attempt (the live one: controller page with Alpine.js)** | `exam-attempt` | `exam-attempt/main.blade.php`, `exam-attempt/layout.blade.php`, `components/exam-attempt/*`, `resources/js/exam-attempt.js`, `resources/js/exam-attempt-app.js` |
| Exam result | `student.exams.result` | `exam/student-result.blade.php` |
| Grades | `student.grades.index` | `livewire/student/grade/index.blade.php` |
| Classroom | `student.classrooms.index` | `livewire/student/classroom/*` |
| Profile (all roles use it) | `user.profile` | `user/profile.blade.php` |

The Livewire attempt page (`exams.attempt`, `app/Livewire/Student/ExamAttempt.php`,
`livewire/student/exam-attempt*`) is not the live page: nothing links to it
(`StudentExamController.php:103` redirects to `exam-attempt`). It is not rebuilt; see rule 8.

### Teacher (T032 to T037)
| Page | Route | View today |
|---|---|---|
| Dashboard | `dashboard.teacher` | `teacher/dashboard.blade.php` |
| Exam list (with the add-exam dialog) | `exams` | `exam/teacher.blade.php`, `livewire/exam/add-exam.blade.php` |
| New exam | `exams.create` | `exam/create.blade.php`, `livewire/exam/add-exam.blade.php` |
| Exam detail | `exams.show` | `exam/show.blade.php` |
| Exam edit with the question editor | `exams.edit` | `exam/edit.blade.php`, `livewire/exam/edit-exam.blade.php`, `teacher/exam/question-editor.blade.php`, `teacher/exam/question-text-editor.blade.php`, `components/editor-btn.blade.php`, `components/icons/editor/*`, `resources/js/question-editor.js` |
| Assign to classes | `exams.assignments.index` | `exam-assignment/index.blade.php`, `livewire/exam-assignment/assign-classes.blade.php`, `livewire/data-table.blade.php` |
| Grades of one exam | `teacher.exams.grade.index` | `grade/teacher/index.blade.php`, `livewire/grade/teacher/teacher-grade-index.blade.php`, `data-table.blade.php` |
| Correction | `teacher.exams.grade.correction` | `grade/teacher/correction.blade.php`, `livewire/grade/teacher/correction.blade.php` |
| Classrooms | `teacher.classrooms` | `classroom/teacher/classroom.blade.php`, `livewire/classroom/teacher/*` |

### Admin (T032, T033, T038, T039)
| Page | Route | View today |
|---|---|---|
| Dashboard | `admin.dashboard` | `livewire/admin/dashboard/*` |
| Classrooms (two panels, four tabs, add, edit, delete, homeroom teacher) | `admin.classrooms` | `livewire/admin/classroom/*` |
| Students (the mockup's "Data Siswa": table, add, edit, delete, upload) | `admin.students.index` | `admin/student/index.blade.php`, `livewire/admin/student/*` |
| Teachers (table, add, edit, delete, upload) | `admin.teachers.index` | `admin/Teacher/Index.blade.php`, `livewire/admin/teacher/*` |

Routes that render nothing today are not built: the other actions of the admin `students` and
`teachers` resources, and all of `admin.courses.*` and `admin.teachings.*` (empty controller
methods; `admin/Teaching/index-teaching.blade.php` names a Livewire component that does not
exist). T040 lists them under OPEN for the back-end milestones.

The mockup shows three pages: student dashboard, exam page and admin Data Siswa. Every other
page has no mockup of its own. It is built from the same components, in the shell of the
mockup section its role belongs to (student: top tab bar; teacher and admin: the side menu of
the admin section), and its screenshot is what the owner judges.

## Rules
1. **Front end only.** Blade views, Blade components, CSS and the page's JavaScript may
   change. Routes, validation, queries, policies, models, migrations and what the server
   stores do not. Two exceptions: a controller or Livewire class may pass a value it already
   has to its view (for example the server's current time), and rule 8. Anything else that
   needs the server is written under OPEN and left.
2. Student pages use `components/layouts/student`; the exam attempt uses a new
   `components/layouts/exam` (no navigation, timer always visible). The profile page keeps
   working for teacher and admin: it takes the layout of the role that opens it.
   Teacher and admin pages use a new `components/layouts/staff`: the side menu of the mockup's
   admin section, one menu per role, same head as the student layout (Vite only, `lang="id"`,
   skip link, toasts). It is not named `app`: `components/layouts/app.blade.php` exists and
   belongs to the unused Livewire attempt page. Until T033 the profile page keeps the old
   layout for teacher and admin; T033 moves it.
3. Pages are built from `x-ui.*` components. If a page needs something the set lacks, the
   component is extended and added to the gallery; no one-off copies of a component's classes.
4. All visible text is Indonesian; `<html lang="id">` on these layouts; grades 7 to 9 wording.
5. Loading placeholders (`*-placeholder.blade.php`) use the skeleton component.
6. Scripts and styles a student page needs come from the Vite bundle, not from a CDN: Alpine
   for the exam page, Quill and KaTeX styles. Student pages load only what they use.
7. When a page is done, view files it no longer uses are deleted in the same task, after a
   search shows no other user.
8. **Needs the owner's yes when m3 is approved:** T031 removes the unused Livewire attempt
   page (route, class, views). It is the page where any student can open another student's
   attempt and read the answer key; removing it is one route and dead code, and closes that
   hole without touching the live page.

9. Teacher and admin pages: Livewire actions, properties, validation and queries stay as
   they are. Besides rule 1's exceptions, the `#[Layout]` attribute of a full-page Livewire
   class may change to the new layout. The names a view uses to talk to its class
   (`wire:model`, `wire:click`, entangled properties, events) are kept; a task that must
   change one says so in its report. The question editor keeps its autosave route and payload
   shape.
10. The access findings on these pages (teachers changing other teachers' exams, admin
   Livewire actions without an admin check: A-14 to A-17, A-26, P16) are not fixed here and
   must not get worse: no rebuilt view shows an action or a record the old view did not.

## Defects fixed in this milestone
Each is a requirement of the task that rebuilds the page. Ids are from the audit
(`docs/product/audit/frontend.md` on branch `agent/d1-product-docs`) and from the m2 reviews;
the text here is enough to work from.

Exam attempt, behaviour (`resources/js/exam-attempt.js`):
- F-3: a failed autosave is invisible (errors only go to the console). The page shows the save
  state with `x-ui.exam.autosave-badge`: saved, saving, failed with a retry; an expired
  session (HTTP 419 or 401) tells the student to log in again in a new tab, without losing
  what is typed.
- F-4: answers changed while a save is in flight are dropped. Only the indexes that were sent
  are cleared.
- F-5: up to 30 seconds of answers are lost when the tab closes. Save after a change with a
  short debounce, and on `pagehide` (`sendBeacon` or `fetch` with `keepalive`), keeping the
  existing autosave route and its payload shape.
- F-6: the countdown uses the device clock. The page gets the server's current time and
  counts from the difference; uses `x-ui.exam.timer` or `countdown`.
- F-7: at zero the page only opens a dialog. It submits by itself and keeps the button as a
  retry if the submit fails.
- F-9: the "n dari m soal terjawab" counter updates as the student answers, with the m2 rule:
  an essay counts when its trimmed text is not empty.
- F-10: remove `console.log(this.questions)`.

Exam attempt, page:
- F-8: the question viewer stylesheet never loads (`<style src>`); load it through Vite.
- F-11: English labels ("Previous", "Next", "Duration", "Submit") become Indonesian.
- F-12: the timer card has two conflicting backgrounds and a class that does not exist.
- F-19: Alpine, Quill and KaTeX styles come from jsDelivr; bundle them (rule 6).
- F-31: keyboard and screen reader: options are real radios (`x-ui.exam.option`), flag and
  question-list toggles are buttons with names, the essay textarea has a label, the grid says
  answered and flagged in text for assistive technology (`x-ui.exam.question-grid`), the
  submit dialog is `x-ui.confirm` (focus trap, Escape, not closable while submitting), no
  button inside a link.

Result page:
- F-13: the page shows invented numbers and two invented question cards to every student.
  It shows only what the server really passes (title, name, class, final score, question
  counts) and what can be printed from `$questions` and `$questionAnswers` without a new
  query. The reference answer and the correct option are **not** printed (whether students
  may see them is the owner's open question Q-F2). The hard-coded pass mark 75 stays as the
  value but is shown in text as well as colour.

Layout and components (from the m2 reviews):
- F-14, F-15: `lang="id"`; a skip link that becomes visible on focus.
- P21: profile menu items in the student layout show a real focus outline.
- P22: error and warning toasts stay until dismissed; others pause on hover and focus.
- P23: the confirm dialog puts focus back on its button after a failed request and catches
  the rejected promise.
- `app.css:13` makes `[x-cloak]` do nothing: fix, and check no page flashes hidden content.
- `welcome.blade.php` loads Figtree from fonts.bunny.net: use the self-hosted font or delete
  the page if no route renders it.

Staff layout (T033):
- F-14, F-15 on the new layout; the mobile menu button has `aria-expanded` and `aria-controls`.
- F-16: the current page is marked with `aria-current="page"`; the admin Students link is
  marked on `admin.students.*`; menu labels are Indonesian.
- F-18, F-20: nothing from unpkg; the unused Lucide import and its two script tags go.

Teacher pages:
- F-24 (T034): the dashboard shows only real data. It uses what the controller already passes
  (`$teacherData`, `$teachings`, `$courses`, `$classrooms`, `$exams`, `$teacher`); a card with
  no real data behind it is removed and listed under OPEN.
- F-26, F-33 (T035): publish and delete on the assignment table are buttons with names, each
  behind `x-ui.confirm`; the delete label says assignment, not question.
- F-21, F-23, F-27 (T036): KaTeX and Quill come from the bundle only; deleting a question asks
  first; minimise, "Tambah Pertanyaan" and the correct-answer choice are real buttons or
  radios with names.
- F-25 (T037): the correction page shows each question with the same viewer as the exam page
  (formulas rendered, no raw tags, no empty box when the content is in `question_delta`),
  from data the page already has. If that needs a new query or a stored field, it is written
  under OPEN and the page says the question cannot be shown instead of showing an empty box.

Admin pages:
- F-33 (T038): the clickable `<span>` on the dashboard is a button; icon-only actions have
  accessible names.
- F-32 (T034 to T039): every dialog is `x-ui.modal`, `x-ui.confirm` or `x-ui.side-panel`; the
  old `components/modal.blade.php` and `modal-form.blade.php` have no user left.

Old code removed at the end (T040): F-28 (one toast: `x-ui.toast`), F-29 (the old
`ui/detail-card`), F-30 (views nothing renders), the old layouts and sidebars, and every old
component in the table of audit section 7.

Not in this milestone (server side, later milestones): question HTML is printed raw (F-2,
needs a cleaner on the server); the server does not enforce the time limit or the exam window;
who may open which attempt or result. The exam page must not make any of these worse.

## How it is checked
- Render tests with factory data for every page: empty, one item, many items; for the exam:
  unanswered, answered, flagged, time nearly up, each submit state, a failed save. Each test
  writes HTML; `html-shot` at 1440 and 390 reports no overflow or load warning; screenshots go
  to `docs/ui/pages/` (and `docs/ui/pages/before/` from T014 and T032).
- Teacher and admin pages the same way, each as its own role: empty, one item, many items;
  every dialog and side panel open; the question editor with each question type; the
  correction page with a multiple-choice and an essay answer. A test logs in as the wrong role
  for one teacher and one admin route and still gets what it gets today (rule 10).
- Livewire pages: a test calls one existing action per rebuilt component (add, edit, delete,
  upload, publish, save a score) and shows it still works with the new view.
- The exam JavaScript is tested where the behaviour is (F-3 to F-7, F-9): a small test
  harness for `exam-attempt.js` run with Node (the autosave list, the countdown from server
  time, submit at zero, save on pagehide), with the request function replaced by a fake. If
  that needs a dev dependency, name it under OPEN and use plain `node --test` if possible.
- `npm run build`, `php artisan test`, the lint command of `.agentic.json` pass.
- The built page for the exam route contains no `cdn.jsdelivr.net` and no `fonts.bunny.net`.
  After T040 no rendered page of any role contains `cdn.jsdelivr.net`, `unpkg.com` or
  `fonts.bunny.net`, and a search finds no use of `layout.main`, `layout.secondary`,
  `sidebar.*` or the old components.
- T041: every page screenshot at 1440 and 390 is compared with the mockup section of its
  role; what differs is fixed or justified in the report.
- The owner looks at the pages on the dev site (`docs/dev-container.md`) after the merge;
  agents do not start the full stack (its first seeding takes 25 minutes).

## Out of scope
Features the mockup shows but the app lacks; pages with no view today (admin courses and
teachings); any back-end rule, including who may do what on teacher and admin pages; splitting
the script bundle per page and regrouping the view folders (m4).

## Open questions
- Mockup extras with no back end (streak chip, flag-a-question if not stored): shown only if
  the data exists today; otherwise left out and listed under OPEN.
- Q-F2 (owner): may a student see the reference answer and the correct option on the result
  page? Until answered: no.

- Teacher pages have no mockup of their own (see "Pages"). If the owner wants to see one
  before they are built, a mockup task goes before T034; default: no.
- F-17 (the layout looks up the role on every render): the staff layout picks its menu the
  way `layout/main` does today; the lookup itself is a back-end matter.

### T016 parts
- A: `livewire/student/dashboard/active-exams.blade.php`
- B: `livewire/student/dashboard/average-scores.blade.php`, `latest-scores.blade.php`
- C: `livewire/student/dashboard/exam-status-cards.blade.php`
`main.blade.php` and `main-placeholder.blade.php` are done by one engineer after A to C return.

### T018 parts
- A: grades page (`livewire/student/grade/*`)
- B: classroom page (`livewire/student/classroom/*`)

### T020 parts
- A: `resources/js/exam-attempt.js`, `resources/js/exam-attempt-app.js` and their Node tests
  (F-3 to F-7, F-9, F-10). The names and events the view must provide are fixed in T019's
  report and are not changed here without saying so.
- B: question card, answer types and the submit states in the Blade views (F-8, F-31).

### T033 parts
- A: `components/layouts/staff` with the teacher and the admin menu, and the profile page on it
- B: components the teacher and admin pages need that the set lacks, each added to the gallery:
  at least the table toolbar (search, filter, bulk action) of the mockup's Data Siswa and a
  file drop zone for the two upload dialogs

### T034 parts
- A: `teacher/dashboard.blade.php`
- B: `classroom/teacher/classroom.blade.php`, `livewire/classroom/teacher/*`

### T035 parts
- A: `exam/teacher.blade.php`, `exam/create.blade.php`, `exam/show.blade.php`,
  `livewire/exam/add-exam.blade.php`
- B: `exam-assignment/index.blade.php`, `livewire/exam-assignment/assign-classes.blade.php`,
  `livewire/data-table.blade.php`

### T037 parts
- A: `grade/teacher/index.blade.php`, `livewire/grade/teacher/teacher-grade-index.blade.php`,
  `livewire/grade/teacher/data-table.blade.php`
- B: `grade/teacher/correction.blade.php`, `livewire/grade/teacher/correction.blade.php`

### T038 parts
- A: `livewire/admin/dashboard/*`
- B: `livewire/admin/classroom/index-left-panel*.blade.php`, `add-classroom.blade.php`,
  `edit-classroom.blade.php`
- C: `livewire/admin/classroom/index-right-panel*.blade.php`, `tabs/*`, `form/*`
`livewire/admin/classroom/index.blade.php` is done by one engineer after B and C return.

### T039 parts
- A: `admin/student/index.blade.php`, `livewire/admin/student/*`
- B: `admin/Teacher/Index.blade.php`, `livewire/admin/teacher/*`
