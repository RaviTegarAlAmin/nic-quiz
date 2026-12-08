# Audit: frontend

Part D of T024. What the browser side of NIC-Quiz looks like after m2, where it differs from
`docs/specs/m2-ui-foundation.md` and `docs/specs/m3-student-pages.md`, and what is wrong with
it. What those two specs already say (the B2 tokens, the `components/ui/` set, the gallery, the
student layout, the list of student pages m3 rebuilds) is not repeated here.

Evidence comes from reading the code only: no database query, no `.env`, no running the app,
no tests or builds run. Paths are relative to the repository root. Views are under
`resources/views/` unless the path says otherwise.

How to read this file:

- Each finding has an id (`F-1`, `F-2`, ...), a **severity** and a `file:line`.
  - **critical**: security hole or data loss.
  - **major**: wrong or fragile behaviour.
  - **minor**: cleanliness, dead code, small risk.
- Each statement is marked as one of **today** (what the code does now, cited), **must** (a
  requirement), **recommended** (a suggestion with its reason and cost) or **open** (a question
  for the owner with a recommended answer).
- Findings already in the other audit files are referred to by id and not repeated:
  `A-n` in `audit/auth.md`, `D-n` in `audit/data.md`, `B-n` in `audit/backend.md`.

Terms used:

- **Layout**: the outer page (head, scripts, navigation) that a page's content is placed into.
- **CDN**: a third-party server that hosts a script or stylesheet; the page loads it from
  there instead of from the app's own server.
- **Bundle**: the one JavaScript file that Vite builds from `resources/js/app.js` and its imports.
- **Alpine**: the small JavaScript library behind `x-data`, `@click`, `x-show` in the views.
  Livewire ships its own copy of Alpine.
- **XSS** (cross-site scripting): text stored by one user that the browser of another user runs
  as a script.

---

## 1. Summary

The most important differences from the two specs:

1. **today**: the live student exam attempt is the controller page with Alpine JS
   (`exam-attempt/main.blade.php`, `resources/js/exam-attempt.js`), not the Livewire page that
   `docs/specs/m3-student-pages.md` lists as "the live one" (F-1). m3 as written would rebuild
   a page no student reaches and leave the real one in the old look.
2. **today**: the live exam page puts the question text into the page as raw HTML (F-2,
   critical), saves answers in a way that can lose them without telling the student (F-3 to
   F-5), and is not usable by keyboard (F-31).
3. **today**: two pages show made-up numbers as if they were real: the student result page
   (F-13) and the teacher dashboard (F-24). Section 3 answers `auth.md` Q-3.
4. **today**: scripts come from five sources, three of them CDNs, two of them without a fixed
   version (F-18, F-19). The bundle carries libraries that no page uses (F-20).
5. **today**: the teacher and admin pages, which m2 and m3 leave alone, keep the old layout and
   old components, with three toast implementations and a dozen dead views (sections 6 and 7).

## 2. The two exam attempt pages

**today**: two implementations exist side by side (B-5). Which one a student gets:

| | Controller page | Livewire page |
|---|---|---|
| Route | `exam-attempt` (`routes/web.php:60`), autosave `:61`, submit `:62` | `exams.attempt` (`routes/web.php:58`) |
| Reached from | the Start button: `StudentExamController.php:103` redirects here after the forms at `exam/student.blade.php:43` and `livewire/student/dashboard/active-exams.blade.php:57` | nothing: no `route('exams.attempt')` exists in `resources/` or `app/`; reachable only by typing the URL |
| Layout | `exam-attempt/layout.blade.php` | `components/layouts/app.blade.php` (`app/Livewire/Student/ExamAttempt.php:15`) |
| View | `exam-attempt/main.blade.php`, `components/exam-attempt/*` | `livewire/student/exam-attempt.blade.php`, `livewire/student/exam-attempt-component/*` |
| Behaviour | Alpine data `examAttempt` in `resources/js/exam-attempt.js` | Livewire actions; authorization commented out (A-11, B-14), answer key in the page (A-12), timer reset (B-18) |

- **F-1 (major)** today: `docs/specs/m3-student-pages.md` (Pages table, row "Exam attempt")
  names the Livewire page `exams.attempt` as "the live one", and its rule 6 says the
  controller page is "not rebuilt". The code says the opposite (table above). `auth.md` Q-4
  already recommends removing the Livewire route. must: the m3 spec is corrected before m3
  starts, so that m3 rebuilds `exam-attempt/main.blade.php` and `components/exam-attempt/*`
  on the B2 components and keeps the `resources/js/exam-attempt.js` behaviour, and the
  Livewire page is removed (open question Q-F1). The m2 exam components
  (`components/ui/exam/*`) are props-and-slots Blade components that work with Alpine, so they
  fit the controller page.

Findings on the live controller page (server-side gaps such as the time limit, B-16, B-17,
B-19, are not repeated):

- **F-2 (critical)** today: question text is written into the student's page as raw HTML.
  `resources/js/exam-attempt.js:123` sets `this.questionViewer.root.innerHTML =
  this.currentQuestion.question` whenever a question is not rich text with a delta (`:117`).
  The server stores `question` as any string (`QuestionEditorController.php:31`, `:91`) and
  takes `is_rich_text` from the request, defaulting to `false` (`:93`). A teacher login, or
  anyone who can post to the question editor (A-17), can store `<img src=x onerror=...>` in a
  question; it then runs in the browser of every student who opens that exam, with the
  student's session and CSRF token. The teacher editor does the same with `quill.root.innerHTML`
  (`resources/js/question-editor.js:109`), so a teacher who opens another teacher's exam (A-14)
  is exposed too. must: question HTML is sanitised on save with an allow-list, and the viewer
  loads only Quill deltas or sanitised HTML.
- **F-3 (major)** today: a failed autosave is invisible. Errors go to `console.log` only
  (`resources/js/exam-attempt.js:240-251`); nothing on the page changes. An expired session or
  CSRF token (HTTP 419), a server error or a lost connection all look like success to the
  student, who then loses every answer since the last good save. m2 built
  `components/ui/exam/autosave-badge.blade.php` for this, but m3 rule 1 freezes the exam JS.
  must: the page shows the save state (saved, saving, failed with retry); this is a small JS
  change that m3 must be allowed to make.
- **F-4 (major)** today: answers typed while a save is in flight are dropped from the save
  list. `autoSave` builds the list from `isDirtyIndex` (`exam-attempt.js:212-219`), awaits the
  request (`:226`) and then clears the whole list on success (`:246-248`). A change made during
  that request is not saved until the student changes that question again; if the next step is
  submit, `submit` calls `autoSave` (`:262`), finds nothing to save, and the change is lost.
  recommended: remove only the indexes that were sent. Cost: a few lines.
- **F-5 (major)** today: up to 30 seconds of answers are lost when the tab closes or reloads.
  Saves run every 30 s (`exam-attempt.js:53-55`) and there is no `beforeunload` handler or
  `sendBeacon` anywhere in `resources/js`. recommended: save on change with a short debounce
  and on `pagehide`. Cost: small.
- **F-6 (major)** today: the countdown uses the device clock. `getRemainingSeconds` subtracts
  the server's `start_at` from `Date.now()` (`exam-attempt.js:181-188`; `startAt` from
  `exam-attempt/main.blade.php:42`). A school laptop whose clock is ten minutes off shows ten
  minutes too few or too many. recommended: send the server's current time with the page and
  count from the difference. Cost: small. The server-side limit is B-16.
- **F-7 (major)** today: when the time runs out the page does not submit. It opens the
  "Waktu Habis" dialog (`exam-attempt.js:62-67`) whose only action is a button the student
  must press (`components/exam-attempt/submit/times-up.blade.php:25`). A student who has walked
  away leaves the attempt `ongoing` (B-19). recommended: submit automatically at zero and keep
  the button as a retry. Cost: small; the real fix is server-side (B-16, B-19).
- **F-8 (minor)** today: the question viewer stylesheet never loads.
  `exam-attempt/main.blade.php:30` uses `<style src="resources/css/quill-question-viewer.css">`;
  `<style>` has no `src` attribute, and the file is not a Vite input (`vite.config.js:7`).
- **F-9 (minor)** today: the "n Dari m Soal Terjawab" counter is rendered once by the server
  (`exam-attempt/main.blade.php:91`) and never changes while the student answers.
- **F-10 (minor)** today: `console.log(this.questions)` on every exam page load
  (`exam-attempt.js:40`). The questions carry no answer key on this page
  (`ExamAttemptController.php:35`, `:38`), so this is noise, not a leak.
- **F-11 (minor)** today: mixed languages on the exam page: "Previous", "Next", "Duration",
  "Submit" (`exam-attempt/main.blade.php:157`, `:165`, `:232`, `:245`) next to Indonesian text.
- **F-12 (minor)** today: the timer card has both `bg-white` (from
  `components/card.blade.php:1`) and `bg-black` (`exam-attempt/main.blade.php:231`); which one
  wins depends on the order Tailwind writes the classes, not on intent. `text-md` (`:232`) is
  not a Tailwind class.

## 3. Result page, and the answer to `auth.md` Q-3

- **F-13 (major)** today: the student result page shows invented data to every student.
  Only the title, name, class (`exam/student-result.blade.php:9-17`), the final score (`:46`)
  and the two question counts (`:63`, `:68`) come from the server. "Jawaban PG Benar 16"
  (`:72-73`), "Nilai Esai 45 / 50" (`:77-79`), and both question cards with their questions, options,
  answers, scores and "Kemiripan: 80%" (`:92-192`) are hard-coded. The controller loads
  `questionAnswers` and `questions` (`StudentExamController.php:58-70`) but the view uses
  neither. The pass mark 75 is hard-coded (`:43-44`) and shown by colour only.
  must: the page shows only real data, or nothing, until it is built.

**today**, answer to Q-3 ("does the result view print `ref_answer`?"): no. The view prints no
field of `$questions` or `$questionAnswers`, so neither `ref_answer` nor `ref_answer_embed`
reaches the page. Blade renders on the server, so data passed to a view but not printed is not
sent to the browser. But the placeholder design shows a "Jawaban Acuan" (reference answer)
block (`exam/student-result.blade.php:173-180`) and marks the correct multiple-choice option
(`:121`). Whoever wires the page to real data will print `ref_answer` unless the owner decides
otherwise. The page is shown without any check that the assignment is finished or published
(`auth.md` Q-3, B-23). See open question Q-F2.

## 4. Layouts

**today**: five layouts, each with its own head and script set.

| Layout | Used by | Scripts |
|---|---|---|
| `layout/main.blade.php` | every teacher and admin page, the old student pages, the full-page Livewire components (`#[Layout('layout.main')]`, e.g. `app/Livewire/Admin/Dashboard/Main.php:37`) | Vite bundle, Livewire (with its Alpine), Quill CSS from CDN (`:12`) |
| `layout/secondary.blade.php` | both login pages | Alpine from CDN (`:9`), CSS from Vite, no bundle |
| `exam-attempt/layout.blade.php` | the live exam page | Vite bundle, Alpine and Alpine Focus from CDN (`:17`, `:19`), Quill and KaTeX CSS from CDN (`:8-9`), Lucide from unpkg (`:39`) |
| `components/layouts/app.blade.php` | only the unused Livewire exam page (`ExamAttempt.php:15`) | Vite bundle, Livewire, Lucide from unpkg (`:30`) |
| `components/layouts/student.blade.php` | only the gallery today (as m2 planned) | Vite bundle, Livewire |

- **F-14 (minor)** today: `<html lang="en">` on pages whose text is Indonesian
  (`layout/main.blade.php:2`, `layout/secondary.blade.php:2`). Screen readers read Indonesian
  with English pronunciation. The other three layouts use the app locale.
- **F-15 (minor)** today: the skip link in `layout/main.blade.php:18` is `sr-only` with no
  `focus:not-sr-only`, so a keyboard user never sees it. The mobile menu button (`:53-67`) has
  no `aria-expanded` or `aria-controls`.
- **F-16 (minor)** today: the sidebar marks the current page with an English
  `<span class="sr-only">active</span>` (`sidebar/admin.blade.php:24-26`) instead of
  `aria-current="page"`, and the check for the admin Students link uses `students*` (`:77-78`)
  while the route is `admin.students.index`, so the bold text and the hint never appear there.
  Sidebar labels are English ("Exams", "Classrooms", `sidebar/teacher.blade.php:53`, `:83`) in
  an Indonesian app.
- **F-17 (minor)** today: `layout/main.blade.php:33-39` picks the sidebar from the
  `auth()->user()->student`, `->teacher` and `->admin` relations on every page render, a second
  role lookup next to the cached one in `EntityResolver` (A-29, B-38).
- recommended: after m3, one layout per role family (student and exam from m2/m3, then one for
  teacher and admin in their milestones), all with the same head: Vite only, no CDN, locale from
  config. Reason: today a fix to the head must be made five times. Cost: part of the teacher and
  admin milestones.

## 5. Script loading

- **F-18 (critical)** today: third-party scripts run on logged-in pages without a fixed version
  or an integrity hash. `https://unpkg.com/lucide@latest` (`exam-attempt/layout.blade.php:39`,
  `components/layouts/app.blade.php:30`) and `alpinejs@3.x.x` / `@alpinejs/focus@3.x.x` from
  jsDelivr (`exam-attempt/layout.blade.php:17`, `:19`; `layout/secondary.blade.php:9`) load
  whatever version those hosts serve that day, with no `integrity` attribute. Code the project
  never reviewed runs on the exam page with the student's session; a bad release or a
  compromised CDN changes the exam for every student. Ranked critical because it is a security
  exposure, although it needs a third party to fail first. must: every script comes from the
  Vite build, as m2 already requires for the font.
- **F-19 (major)** today: the live exam page needs jsDelivr to work. Alpine, which runs the
  whole exam page, comes only from the CDN there (`exam-attempt/layout.blade.php:19`); the
  bundle does not include Alpine (`resources/js/app.js:1-12`). If the school network blocks or
  slows jsDelivr, the exam page shows no questions. Quill and KaTeX stylesheets also come from
  the CDN (`:8-9`).
- **F-20 (minor)** today: the bundle loads on every page what one page needs.
  `resources/js/app.js` imports the exam page code (`:2`), the question editor (`:3`),
  Chart.js (`:4`), Quill (`:7`), KaTeX (`:8`) and the full Lucide icon set (`:6`). Lucide is
  never used: no view has a `data-lucide` placeholder; all icons are inline SVG or
  `components/ui/icon.blade.php`. So `createIcons({ icons })` (`:15`) and both unpkg Lucide
  tags do nothing but cost download time. recommended: drop Lucide now (cost: delete three
  lines and two tags); split page scripts in m4 as `m2-ui-foundation.md` already plans.
- **F-21 (minor)** today: KaTeX is loaded twice, in two versions, on the exam edit page.
  `exam/edit.blade.php:10-11` loads KaTeX 0.16.11 and its CSS from jsDelivr with a plain
  `<script>`, which runs first, while the page is parsed. The Vite bundle
  (`layout/main.blade.php:10`) is a module script, so it runs after parsing and sets
  `window.katex` back to the npm `katex ^0.16.43` build (`resources/js/app.js:11`,
  `package.json:21`). The npm copy wins: the page uses the 0.16.11 CSS with the 0.16.43 JS, and
  the CDN script is downloaded for nothing. The exam attempt page also pairs the 0.16.11 CSS
  (`exam-attempt/layout.blade.php:9`) with the bundle's 0.16.43 JS.
- **F-22 (minor)** today: `resources/js/exam-attempt-app.js` and
  `resources/js/question-editor-app.js` import Alpine and start it, but they are not Vite
  inputs (`vite.config.js:7`) and no view loads them. Dead files; the `alpinejs` package
  (`package.json:19`) is used only by them.
- **F-23 (minor)** today: Quill JS is loaded from jsDelivr at the end of two identical dead
  views (`livewire/question/add-question.blade.php:174`,
  `components/teacher/exam/add-question.blade.php:174`), on top of the Quill in the bundle.

## 6. Teacher and admin pages

**today**: all of them use `layout/main.blade.php` and the old components (section 7). The
admin pages are Livewire (`livewire/admin/*`); the teacher pages are controller views with
Livewire parts and the Alpine question editor.

- **F-24 (major)** today: the teacher dashboard is mostly placeholder. Only the course names
  are real (`teacher/dashboard.blade.php:18-23`). "8 Ujian" (`:42`), "Ujian Bab 1 Seni Budaya"
  (`:73`) with the class tags 8.3, 8.2, 8.4 (`:75-77`, the same pill style as `:149`), the
  notice for "Kelas 8.1, 8.3, dan 8.5" (`:188`), "IPS" (`:102`) and the rest are hard-coded. The
  controller computes `$exams` and `$classrooms` (`DashboardController.php:29-35`) and the view
  ignores them. must: show real data or remove the cards.
- **F-25 (major)** today: the teacher correction page cannot show most questions. It prints
  `question` as escaped text in a disabled textarea
  (`livewire/grade/teacher/correction.blade.php:173`) and as an 80-byte preview (`:136`). New
  questions are saved with `question` empty and the content only in `question_delta`
  (`QuestionEditorController.php:53-55`), so the teacher sees an empty box or "Soal kosong...";
  edited questions hold Quill HTML, so the teacher sees raw tags. Formulas are not rendered.
  must: the correction page renders questions with the same viewer as the exam page.
- **F-26 (major)** today: the exam assignment table publishes and deletes on a single click of
  a `<div>`, with no confirmation (`livewire/data-table.blade.php:73`, `:87`). The delete icon
  is titled "Hapus Pertanyaan" (delete question) although it deletes the assignment (`:88`).
  Authorization of these actions is A-26.
- **F-27 (minor)** today: the question editor deletes a question on one click with no
  confirmation or undo (`teacher/exam/question-editor.blade.php:62`); the deletion is saved on
  the next autosave. Minimise and "Tambah Pertanyaan" are `<div>` click targets (`:49`, `:96`).
  The correct-answer choice is a clickable `<div>`
  (`teacher/exam/question-text-editor.blade.php:58`).

## 7. Duplicate and dead components and views

**today**, components that exist twice: an old file, still used by teacher, admin and the live
exam page, next to the m2 file.

| Old | Uses | m2 counterpart |
|---|---|---|
| `components/button.blade.php` | 40 | `ui/button` |
| `components/card.blade.php` | 59 | `ui/card` |
| `components/tag.blade.php`, `class-status-tag.blade.php` | 27, 11 | `ui/tag`, `ui/score-badge` |
| `components/link-button.blade.php` | 1 | `ui/link-button` |
| `components/modal.blade.php`, `modal-form.blade.php` | 8, 8 | `ui/modal`, `ui/confirm` |
| `components/toast.blade.php`, `ui/toast-legacy.blade.php` | 7, 1 | `ui/toast` |
| `components/form-input.blade.php`, `label.blade.php`, `floating-select.blade.php` | 34, 65, 3 | `ui/field`, `ui/input`, `ui/textarea`, `ui/select` |
| `components/response/no-data.blade.php` | 1 | `ui/empty-state` |
| `components/exam-attempt/submit/*` | live exam page | `ui/exam/submit-state` |

Counts are `<x-name` occurrences in `resources/views`.

- **F-28 (minor)** today: three toast implementations (`components/toast.blade.php`,
  `components/ui/toast-legacy.blade.php`, `components/ui/toast.blade.php`). The two old ones
  differ in code; the legacy one listens for the `show-toast` window event
  (`ui/toast-legacy.blade.php:21`). recommended: one toast after the teacher and admin
  milestones. Cost: part of those milestones.
- **F-29 (minor)** today: `components/ui/detail-card.blade.php` is an old pre-m2 card (inline
  `shadow-md`, `rounded-xl`, Tailwind grey, `:1`) inside the `ui/` folder that m2 reserves for
  B2 components. It is used 14 times, on the admin dashboard and classroom pages and the
  student dashboard. m2 rule 8 renamed it only if a new `ui/detail-card` was built; none was.
  recommended: rename it `detail-card-legacy` or move it out of `ui/` in m3. Cost: 14 edits.
- **F-30 (minor)** today: views and components that nothing renders:
  - `components/teacher/exam/add-question.blade.php` is byte-identical to
    `livewire/question/add-question.blade.php`; both belong to the dead `AddQuestion` (B-3).
  - `components/teacher/exam/question-editor.blade.php` is an empty `make:component` stub
    (`:1-3`).
  - `components/rich-editor.blade.php` (146 lines), `components/student/grade-card.blade.php`,
    and `components/exam-status-tag.blade.php` with its class
    `app/View/Components/ExamStatusTag.php`: no usage in any view.
  - `app/View/Components/SidebarLink.php:30` renders `components.sidebar-link`, which does not
    exist; nothing uses the class.
  - `test.blade.php`, `welcome.blade.php` (`/` redirects to login, `routes/web.php:31-33`),
    `livewire/students-table.blade.php`, `admin/Teacher/Profile.blade.php`,
    `admin/clasroom/edit.blade.php`, `admin/Classroom/*` (only the dead
    `Admin\ClassroomController` asks for `admin.classroom.index`, lower case, which would not
    find `admin/Classroom/` on Linux), `admin/dashboard.blade.php` (the route uses the Livewire
    dashboard, `routes/web.php:95`), `livewire/grade/index.blade.php` (`GradeIndex` is not
    routed).
  - `DashboardController::studentDashboard` renders `student.dashboard-ppdb` and
    `student.dashboard` (`DashboardController.php:15`, `:18`); no route calls it, and
    `student/dashboard.blade.php` does not exist.
  - `components/layouts/app.blade.php` becomes dead when the Livewire exam page goes (F-1).
  recommended: delete these in one cleanup task after a search confirms no user (m3 rule 7
  already does this for student views). Cost: small.

## 8. Accessibility

Only what the m2 rules (spec item 7) do not already fix by replacing components: the live exam
page and the pages m3 does not rebuild.

- **F-31 (major)** today: the live exam page cannot be used with a keyboard or a screen reader.
  - Multiple-choice options are `<div @click>` (`exam-attempt/main.blade.php:101-102`): no
    focus, no radio role, no checked state for assistive technology.
  - The flag control is a `<div @click>` with only a `title` (`exam-attempt/main.blade.php:61`);
    the question list toggle is a `<div @click>` (`:184`).
  - The essay `<textarea>` has no label (`:138-140`).
  - In the question grid, "answered" is shown by green fill only (`:217`) and "flagged" by an
    orange dot only (`:222-225`); the number buttons have no accessible state.
  - The submit dialog (`components/exam-attempt/submit-form.blade.php:3-4`) has no
    `role="dialog"`, no focus trap and no Escape handling.
  - A `<button>` is nested inside an `<a>` for "Kembali ke Daftar Ujian"
    (`exam-attempt/main.blade.php:14-15`), which is invalid HTML.
  must: m3 rebuilds this page with `ui/exam/option`, `ui/exam/question-grid` and `ui/modal`,
  which are built to these rules (F-1).
- **F-32 (major)** today: the old dialog `components/modal.blade.php:1-25`, used for "Konfirmasi
  Mulai Ujian?" (`exam/student.blade.php:46`) and on teacher and admin pages, has no
  `role="dialog"`, no label, no focus trap and no Escape; focus stays on the page behind it.
- **F-33 (minor)** today: icon-only actions on teacher and admin pages are named only by
  `title`, which screen readers and touch devices do not reliably expose
  (`livewire/data-table.blade.php:74`, `:88`; `teacher/exam/question-editor.blade.php:50`,
  `:62`); `livewire/admin/dashboard/main.blade.php:136` is a clickable `<span>`.
- recommended: when the teacher and admin pages move to the B2 components, the m2 item 7 rules
  apply to them; until then, no separate accessibility pass on pages that will be replaced.
  Reason: the work would be thrown away. Cost: none now.

## 9. Open questions for the owner

- **Q-F1** Which exam attempt page does m3 rebuild? Recommended answer: the controller page
  with Alpine (`exam-attempt/main.blade.php`), because it is the one students use (F-1). Remove
  the Livewire page, its route (`routes/web.php:58`) and `components/layouts/app.blade.php` in
  the same milestone, as `auth.md` Q-4 recommends. Change the m3 spec table and rule 6 before
  m3 starts, and allow m3 the small JS changes in F-3 to F-7.
- **Q-F2** May the student result page show the reference answer and the correct option?
  Recommended answer: yes, but only once the assignment is `finished` and the teacher has
  published results; before that the page shows only "being graded". This decides when the
  server may send `ref_answer` (Q-3, F-13).
- **Q-F3** May any page load from a CDN? Recommended answer: no; everything through Vite, as m2
  already decided for the font (F-18, F-19). Cost: import Alpine Focus if a page needs it, move
  the Quill and KaTeX CSS into `resources/css/app.css`, delete the CDN tags.

## Summary by severity

| Severity | Findings |
|---|---|
| critical | F-2 (question HTML runs as script), F-18 (unpinned CDN scripts) |
| major | F-1, F-3, F-4, F-5, F-6, F-7, F-13, F-19, F-24, F-25, F-26, F-31, F-32 |
| minor | F-8, F-9, F-10, F-11, F-12, F-14, F-15, F-16, F-17, F-20, F-21, F-22, F-23, F-27, F-28, F-29, F-30, F-33 |
