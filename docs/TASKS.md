# Tasks

The queue. Format and rules: `.agentic/core/workflow.md` section 3.

`- [ ] T001 | fix|feat|enhance|chore | boilerplate|hard | Title | done when: <check> | after: T000`

States: `[ ]` todo, `[~]` doing, `[x]` done, `[!]` blocked. Only the owner sets a milestone to
`status: approved`. Nothing under "Proposed" is ever run.

## Milestone: m1-mockup-options | status: done
Spec: `docs/specs/m1-mockup-options.md`

- [x] T001 | chore | hard | mockup: Foundations page in FigCraft (review settings, Theme and Scale variables, six components) | done when: page Foundations exists, design.audit on it has no high finding, docs/mockups/foundations.png and docs/mockups/README.md are committed
- [x] T002 | feat | hard | mockup: Option A - Tenang, single-page HTML (dashboard + component sheet) | done when: docs/mockups/option-a-tenang.html and .png are committed, html-shot at 1440 reports no overflow or load warning, README has its entry | after: T001
- [x] T003 | feat | hard | mockup: Option B - Arena, single-page HTML (dashboard + component sheet) | done when: docs/mockups/option-b-arena.html and .png are committed, html-shot at 1440 reports no overflow or load warning, README has its entry | after: T001
- [x] T004 | feat | hard | mockup: Option C - Rapor, single-page HTML (dashboard + component sheet) | done when: docs/mockups/option-c-rapor.html and .png are committed, html-shot at 1440 reports no overflow or load warning, README has its entry | after: T001
- [x] T005 | feat | hard | mockup: round 2, Option B1 - Kertas, single-page HTML (student dashboard, exam page, admin Data Siswa, components) | done when: docs/mockups/option-b1-kertas.html and .png are committed, html-shot at 1440 reports no overflow or load warning, README has its entry
- [x] T006 | feat | hard | mockup: round 2, Option B2 - Tinta, single-page HTML (student dashboard, exam page, admin Data Siswa, components) | done when: docs/mockups/option-b2-tinta.html and .png are committed, html-shot at 1440 reports no overflow or load warning, README has its entry
- [x] T007 | feat | hard | mockup: round 2, Option B3 - Lembut, single-page HTML (student dashboard, exam page, admin Data Siswa, components) | done when: docs/mockups/option-b3-lembut.html and .png are committed, html-shot at 1440 reports no overflow or load warning, README has its entry

## Milestone: m2-ui-foundation | status: done
Spec: `docs/specs/m2-ui-foundation.md`. Mockup: `docs/mockups/option-b2-tinta.html`.

- [x] T008 | chore | hard | Environment proof in the worktree: composer install, npm ci, npm run build, php artisan view:cache, php artisan test on in-memory SQLite (settings in phpunit.xml, no .env) | done when: all five commands and their output are in the report, `commands` in .agentic.json match what worked, and what cannot work here is written in docs/DECISIONS.md
- [x] T009 | feat | hard | Tokens and font: B2 values in tailwind.config.js and resources/css/tokens.css, Instrument Sans self-hosted through Vite, old palettes kept | done when: npm run build passes, the built CSS contains the token variables and the font files and no fonts.googleapis.com, view:cache passes | after: T008
- [x] T010 | feat | hard | Gallery harness and student layout: ui/gallery page that includes per-part sections, render test that writes it to HTML, html-shot to docs/ui/gallery.png, docs/ui/README.md, components/layouts/student | done when: the render test passes, html-shot at 1440 and 390 reports no overflow or load warning, gallery.png shows the layout with the top tab bar | after: T009
- [x] T011 | feat | hard | Components 1 (parallel parts A, B, C in the spec): actions and icons, form controls, display | done when: every listed component is in the gallery in all its states, render test passes, html-shot has no warning, gallery.png matches the B2 component sheet | after: T010
- [x] T012 | feat | hard | Components 2 (parallel parts A, B, C in the spec): structure, overlays, exam | done when: every listed component is in the gallery in all its states, render test passes, html-shot has no warning, the exam section matches the B2 exam page, spec statement 6 holds | after: T011
- [x] T013 | enhance | hard | Design pass over the whole gallery against the mockup: spacing, type scale, states, contrast, 390 width; fix what differs | done when: gallery.png beside option-b2-tinta.png shows no difference the report cannot justify, contrast of every text token pair is listed and at least 4.5:1 | after: T012
- [x] T022 | fix | hard | Review fixes before merge (P12, P13, P14, P15, P17): countdown runs from the server's remaining seconds; confirm dialog cannot be closed while its action is pending; submit-state uses $slot->hasActualContent(); input, textarea and select focus indicator at least 3:1; dropdown is not clipped inside a card or a table | done when: each fix has a test or a gallery state that shows it, the contrast ratio of the new focus indicator is in the report, npm run build, php artisan view:cache, php artisan test and `vendor/bin/pint --test --diff=main` pass, html-shot at 1440 and 390 has no warning | after: T013
- [x] T023 | chore | hard | Tests for the T012 components (P19): question grid answered rule (essay with text counts) and #soal-N links, pagination folding, confirm aria and pending state, modal and side-panel markup, toast-legacy, exam option, timer, autosave badge, submit states | done when: every component under components/ui/exam and every T012 overlay and structure component is rendered by at least one test, spec statement 6 is covered by a test, php artisan test and `vendor/bin/pint --test --diff=main` pass | after: T022

## Milestone: d1-product-docs | status: done (on branch agent/d1-product-docs, not merged; T029 added there)
Spec: `docs/specs/d1-product-docs.md`. Documents only, no application code.

- [ ] T024 | docs | hard | Audit of the repo as it is (parallel parts A, B, C in the spec, then frontend.md): docs/product/audit/auth.md, data.md, backend.md, frontend.md | done when: the four files exist, every finding has file:line and a severity, auth.md has the table of every route and Livewire action with its guard, the reviewer's sample of twenty findings per file holds
- [ ] T025 | docs | hard | PRD: docs/product/PRD.md - roles, jobs per role marked works / works with defects / missing, open questions with a recommended answer, out of scope | done when: every "defect" and "missing" points to an audit finding or says why it is new, at most 4 pages | after: T024
- [ ] T026 | docs | hard | ERD: docs/product/ERD.md (today, problems, target with roles on one users table, migration path) and docs/product/erd.html (Today and Target views, self-contained) | done when: erd.html matches ERD.md table for table, html-shot at 1440 and 390 has no overflow or load warning, erd-today.png and erd-target.png are committed | after: T024
- [ ] T027 | docs | hard | ARD: docs/product/ARD.md - one record per decision listed in the spec, each with options, recommendation and consequences | done when: all nine decisions have a record with status proposed, each cites the audit findings it answers | after: T025, T026
- [ ] T028 | docs | hard | TRD and roadmap: docs/product/TRD.md, docs/product/README.md, roadmap milestones added to docs/GOALS.md as planned | done when: every requirement names its source and its check, the roadmap places m3, auth with P16, the role and schema change, the scoring queue and m4 to m6, no document contradicts another | after: T027

## Milestone: c1-dev-container | status: done
Spec: `docs/specs/c1-dev-container.md`.

- [x] T030 | feat | hard | Development containers: Dockerfile (dev target, FrankenPHP), compose.yaml (app, vite, queue, scheduler, mysql, redis), first-start preparation, docs/dev-container.md | done when: every check in the spec's "Checks" section is in the report with its output, and `docker compose -p nicquiz-c1 down -v` has run | closed by the planner 2026-12-09, see DECISIONS

## Milestone: m3-student-pages | status: done
Spec: `docs/specs/m3-student-pages.md` (rewritten 2026-12-09: the live exam page is the controller page with Alpine.js; UI and UX defects are fixed with each page). Front end only.
Since 2026-12-09 it covers every role: T032 to T041 put the mockup on the teacher and admin pages (they were m5 and m6). The slug is unchanged.

- [x] T014 | chore | hard | Page render harness: factory data for a student with classes, exams in each state and grades; a render test per student route writing HTML for html-shot; the "before" screenshots | done when: every route in the spec's table renders in a test and has a screenshot of its current look in docs/ui/pages/before/
- [x] T015 | feat | hard | Student layout fixes and shared components (F-14, F-15, P21, P22, P23, x-cloak, welcome page font), then login pages and profile page on the B2 components | done when: render tests pass, screenshots at 1440 and 390 have no warning, teacher and admin still open the profile page in a test, each listed defect has a test or a gallery state | after: T014
- [x] T016 | feat | hard | Student dashboard on the student layout (parallel parts A, B, C in the spec, then main) | done when: render tests pass for empty, one and many items, placeholders use the skeleton, screenshots at 1440 and 390 have no warning | after: T015
- [x] T017 | feat | hard | Exam list and exam result; the result page shows only real data (F-13) | done when: render tests pass for each exam state and for pass, remedial, fail and ungraded results, no hard-coded score or question is left in the result view, the reference answer is not printed, screenshots have no warning | after: T015
- [x] T018 | feat | hard | Grades and classroom pages (parallel parts A, B in the spec) | done when: render tests pass for empty and filled, screenshots have no warning | after: T015
- [x] T019 | feat | hard | Exam attempt 1 (controller page): components/layouts/exam, Alpine and the Quill and KaTeX styles from the bundle (F-19, F-8), timer from server time (F-6), navigation, question grid with the live counter (F-9), Indonesian labels (F-11, F-12) | done when: render tests pass for unanswered, answered, flagged and time nearly up, the built exam page has no jsdelivr or bunny address, the report lists every name and event the view gives to exam-attempt.js, screenshots have no warning | after: T015 | closed by the planner 2026-12-09, see DECISIONS
- [x] T020 | feat | hard | Exam attempt 2 (parallel parts A, B in the spec): save state shown, no dropped answers, save on change and on pagehide, submit at zero (F-3, F-4, F-5, F-7, F-10); question card, answer types, submit states, keyboard and screen reader (F-31) | done when: the Node tests for exam-attempt.js pass for each of F-3 to F-7 and F-9, render tests pass for each answer type and each submit state and a failed save, the autosave and submit requests keep their route and payload shape (shown in the report), screenshots have no warning | after: T019
- [x] T021 | chore | boilerplate | Remove student view files nothing uses any more; list what is left for m4 | done when: a search shows no reference to each deleted file, view:cache and the render tests pass | after: T016, T017, T018, T020
- [x] T031 | fix | hard | Remove the unused Livewire attempt page (route exams.attempt, app/Livewire/Student/ExamAttempt.php, its views); the owner said yes to rule 8 on 2026-12-09 | done when: a search shows no reference, a test shows the old URL returns 404, the live exam page tests still pass | after: T021
- [x] T032 | chore | hard | Page render harness for teacher and admin: factory data (a teacher with courses, classes, exams with every question type, assignments, attempts to correct; an admin with classrooms, students and teachers); a render test per teacher and admin route in the spec's tables, each as its own role; the "before" screenshots | done when: every teacher and admin route in the spec's tables renders in a test and has a screenshot of its current look in docs/ui/pages/before/ | after: T014
- [x] T033 | feat | hard | Staff layout and missing components (parallel parts A, B in the spec): components/layouts/staff with the teacher and admin side menus from the mockup's admin section (F-14, F-15, F-16, F-18, F-20), profile page on it for teacher and admin; table toolbar and file drop zone added to the gallery | done when: render tests pass for the layout as teacher and as admin, the current menu item has aria-current, the new components are in the gallery in all their states, screenshots at 1440 and 390 have no warning, the "before" screenshots of every page other than profile still match | after: T015, T032
- [x] T034 | feat | hard | Teacher dashboard and classrooms (parallel parts A, B in the spec); the dashboard shows only real data (F-24) | done when: render tests pass for empty, one and many items, no hard-coded exam, class or count is left in the dashboard view, cards removed for lack of data are listed under OPEN, screenshots at 1440 and 390 have no warning | after: T033
- [x] T035 | feat | hard | Teacher exam list, new exam, exam detail and assign to classes (parallel parts A, B in the spec); publish and delete ask first (F-26, F-33) | done when: render tests pass for empty and filled and with each dialog open, a test shows add exam, publish and delete assignment still work, publish and delete are named buttons behind a confirm, screenshots have no warning | after: T033
- [x] T036 | feat | hard | Exam edit and the question editor: exam/edit, livewire/exam/edit-exam, teacher/exam/question-editor and question-text-editor, resources/js/question-editor.js; KaTeX and Quill from the bundle only (F-21, F-23), delete asks first and controls are real buttons and radios (F-27) | done when: render tests pass for each question type and for an exam with no question, the autosave request keeps its route and payload shape (shown in the report), the built page has no jsdelivr address, screenshots have no warning | after: T033
- [x] T037 | feat | hard | Teacher grades and correction (parallel parts A, B in the spec); the correction page shows questions with the exam page's viewer (F-25) | done when: render tests pass for no attempt, attempts to correct and corrected ones, a multiple-choice and an essay question with a formula are readable on the correction page, a test shows saving a score still works, screenshots have no warning | after: T033, T019
- [x] T038 | feat | hard | Admin dashboard and classrooms (parallel parts A, B, C in the spec, then index): both panels, four tabs, add, edit, delete and homeroom-teacher forms; placeholders use the skeleton (F-33) | done when: render tests pass for empty and filled, each tab and each form open, a test shows add, edit and delete classroom and change homeroom teacher still work, screenshots at 1440 and 390 have no warning | after: T033
- [x] T039 | feat | hard | Admin students and teachers (parallel parts A, B in the spec): tables with toolbar and pagination, add, edit and delete in a side panel or dialog, upload with the drop zone; students matches the mockup's Data Siswa | done when: render tests pass for empty, one page and several pages and with each panel open, a test shows add, edit, delete and upload still work for both, the students screenshot beside the mockup's admin section shows no difference the report cannot justify, screenshots have no warning | after: T033
- [x] T040 | chore | hard | Remove what no page uses any more: layout/main, layout/secondary, sidebar/*, the old components of audit section 7, the extra toasts (F-28), the old ui/detail-card (F-29), dead views and classes (F-30); list what is left for m4 and the routes with no page under OPEN | done when: a search shows no reference to each deleted file, no rendered page of any role contains jsdelivr, unpkg or bunny, view:cache, npm run build and all render tests pass | after: T021, T034, T035, T036, T037, T038, T039
- [x] T041 | enhance | hard | Design pass over every page of every role against the mockup: shell, spacing, type scale, states, 390 width; fix what differs | done when: docs/ui/pages/ has a current screenshot of every route in the spec's tables at 1440 and 390, the report lists each page with "matches" or the difference and why it stays, html-shot has no warning | after: T040

## Proposed

### After m1-mockup-options (proposed 2026-12-08)
Owner picked Arena on 2026-12-08: P1 to P5 concern options A and C and are dropped unless he returns to them.
Recommended order: P1, P2, P3, P4, P5, P6, P7, P8
- P1 | fix | boilerplate | Option C: Escape closes the account menu only when it is open | why: option-c-rapor.html:747 steals focus from the search box; B does it right at option-b-arena.html:780
- P2 | fix | boilerplate | Option C: exam card "Mulai" matches its state | why: option-c-rapor.html:614-621 shows "Belum mulai" with an enabled primary button
- P3 | fix | boilerplate | Contrast fixes in A and C | why: option-a-tenang.html:53,65 muted on sidebar is about 4.45:1; option-c-rapor.html:175 tab count is about 4.3:1
- P4 | fix | boilerplate | Option C rail label fallback (shorter label or overflow-wrap) | why: option-c-rapor.html:61-64 "Dashboard" overflows without Plex Condensed
- P5 | enhance | boilerplate | Option A: use the student grade table like B and C | why: option-a-tenang.html:488-514 is a teacher table, so the sheets do not compare like with like
- P6 | fix | boilerplate | README: restructure the FigCraft section, remove stale sentences | why: docs/mockups/README.md:81-83,103-104,141-142
- P7 | fix | boilerplate | DECISIONS.md: log the HTML-route decision, mark the FigCraft lines superseded | why: docs/DECISIONS.md:5-8
- P8 (taken up as m2-ui-foundation and m3-student-pages, 2026-12-08) | feat | hard | m2-ui-baseline: build the chosen direction into the UI baseline | why: next unfinished goal in GOALS.md; needs the owner's pick first (host fonts locally via Vite)

### After m1-mockup-options round 2 (proposed 2026-12-08)
Recommended order: P9, P10, P11 (P1 to P8 above stay as listed; P1 to P5 only if the owner returns to A or C)
- P9 (now statement 6 of the m2 spec) | fix | boilerplate | B2 Tinta: essay question 27 counts as answered | why: option-b2-tinta.html:954 and handler at 1018-1021 never mark 27 answered; B1 (1077) and B3 (1104) do
- P10 (now statement 6 of the m2 spec) | fix | boilerplate | B1 and B2: grid numbers 26 to 28 scroll to the essay card, not the multiple-choice card | why: option-b1-kertas.html:1026, option-b2-tinta.html:990; B3 does it right at option-b3-lembut.html:1087
- P11 | fix | boilerplate | B3 Lembut: apply the nits listed in STATUS (timer digit colour, "elapsed" wording, essay no. 26 to 28, Komponen card spacing) | why: only needed if Lembut is chosen

### After m2-ui-foundation (proposed 2026-12-08)
Recommended order: P12, P13, P14, P15, P16, P17, P18, P19, P20
- P12 (taken up as T022, 2026-12-08) | fix | boilerplate | Countdown uses the server's remaining seconds, not the device clock | why: ui/exam/countdown.blade.php:173-176 shows the wrong time on a skewed clock; set end = Date.now() + left*1000 in init()
- P13 (taken up as T022, 2026-12-08) | fix | boilerplate | Confirm dialog cannot be closed while its action is pending | why: ui/confirm.blade.php:118-119 vs modal.blade.php:67,69; Escape or backdrop closes "Akhiri ujian" mid-submit
- P14 (taken up as T022, 2026-12-08) | fix | boilerplate | submit-state uses $slot->hasActualContent() | why: ui/exam/submit-state.blade.php:319 renders an empty row inside Livewire views
- P15 (taken up as T022, 2026-12-08) | fix | boilerplate | Input, textarea and select focus indicator at least 3:1 | why: ui/input.blade.php:139 (also textarea:210, select:287) ring-tint-2 is about 1.4:1, WCAG 1.4.11
- P16 | fix | hard | Admin classroom Livewire actions: admin check in each action, persistent EnsureAdmin middleware, #[Locked] classroomId; check the admin student and teacher components too | why: security review, Form/DeleteClassroom.php:37, EditClassroom.php:49, EditHomeroomTeacher.php:37,53, IndexLeftPanel.php:39 (from main, not m2)
- P17 (taken up as T022, 2026-12-08) | fix | boilerplate | Dropdown not clipped by card or table | why: ui/dropdown.blade.php:84-88 inside card.blade.php:30 and table.blade.php:59; use x-anchor and teleport
- P18 | fix | boilerplate | Doc fixes: link-button example route (student.grades.index), question-card focus wording, "HTML must be sanitised on the server" note, "props are code, not data" notes on confirm, countdown, timer, pagination | why: link-button.blade.php:5, question-card.blade.php:25,162-164, security review findings 2 and 4
- P19 (taken up as T023, 2026-12-08) | chore | boilerplate | Tests for the T012 components (question grid answered rule and #soal-N links, pagination folding, confirm aria, toast-legacy) | why: spec statement 6 has only a screenshot behind it; no test covers the 18 T012 components
- P20 | enhance | boilerplate | Size tokens for the repeated pixel values, or a DECISIONS line keeping them; add text-base and text-xs to the README scale | why: about 84 arbitrary values remain, spec statement 3 says none; button.blade.php:138-140, tabs.blade.php:250-251
- Then m3-student-pages (T014 to T021), already proposed: do P12 to P15 before T019, P17 before any table with row actions.

### After m2-ui-foundation, final close (proposed 2026-12-08)
Recommended order: P21, P22, P23, P24, P25 (then P16, P18, P20 above)
- P21 | fix | boilerplate | Profile menu items in the student layout show a real focus outline | why: layouts/student.blade.php:128,135 use focus-visible:outline-none with a 1.16:1 background change; copy dropdown.blade.php:55
- P22 | fix | boilerplate | Error and warning toasts do not auto-dismiss (or pause on hover and focus) | why: layouts/student.blade.php:186 removes every toast after 5 s, WCAG 2.2.1; matters for "Jawaban belum terkirim" in m3
- P23 | fix | boilerplate | Confirm dialog: refocus the confirm button when a failed request unlocks it, and catch the rejected promise | why: ui/confirm.blade.php:69,72 focus drops to body; :54 uncaught rejection
- P24 | chore | boilerplate | npm audit fix for lodash-es (high); decision line for katex and quill (fixes are breaking) | why: security review, package-lock.json, not from m2
- P25 | fix | boilerplate | gate.py: strip only -m/-F message text, still check git add arguments | why: security review, .agentic/scripts/gate.py:53-63,101 lets `git add -f .env` pass (toolkit, low)

### Crash sweep after the mockup (m3): bugs that stop a page from loading (proposed 2026-12-09)
- P38 (taken up as T016, fixed in 0f9033f; first written as P26, renumbered at the m3 merge) | fix | boilerplate | Student dashboard: no division by zero when the student has courses but no graded exam | why: critical, `/student/dashboard` returned 500 (storage/logs/laravel.log 2026-12-09); AverageScores.php divided by `$gradedCourses`, 0 when every row's `average` is null. T016 added the guard at AverageScores.php:62. Check: its render tests name empty, one and many items, not "courses, nothing graded"; add that case if no test covers it
- Sweep the teacher and admin pages for the same kind of crash (a page that does not load on empty or partial data) once they run on the seeded test classroom 7.9.

### After m3-student-pages (proposed 2026-12-10)
Reviews: code review verdict fix (12 findings), security review pass (secret scan clean, no new routes or raw output).
Recommended order: P26, P27, P28, P29, P30, P31, P32, P33, P34, P35, then P36 (s1) and P37 (m4)
- P26 | fix | boilerplate | Admin teacher table: step back a page when the last row of the last page is deleted | why: review 1, IndexTeacherDataTable.php:38, index-teacher-data-table.blade.php:11,59; copy IndexStudentDataTable::currentPageOfStudents
- P27 | fix | boilerplate | Admin student table: resetPage() in mount() so another class opens on page 1 | why: review 2, IndexStudentDataTable.php:25
- P28 | fix | boilerplate | File drop zone clears its chosen file after a successful import | why: review 4, ui/file-drop.blade.php:82,88
- P29 | fix | boilerplate | Exam timer start and end times in one display timezone, or hidden until the owner sets APP_TIMEZONE | why: review 3, exam-attempt/main.blade.php:155 (UTC shows 01.00 for 08.00 WIB)
- P30 | fix | boilerplate | Remove the NIS line on teacher participant rows, or the owner accepts it (rule 10) | why: review 5, teacher-grade-index.blade.php:161-163
- P31 | fix | boilerplate | Edit-exam delete confirm uses the list page's wording (assignments, attempts, grades go too) | why: review 6, livewire/exam/edit-exam.blade.php:34
- P32 | fix | boilerplate | Result page uses AnswerText::hasContent | why: review 7, student-result.blade.php:43 (F-9 one rule)
- P33 | chore | boilerplate | Restore _ide_helper_models.php from 3c4a0fd; git rm the scratch files in storage/framework and ignore them; untrack the .pyc | why: review 8, 9 and security finding 1
- P34 | fix | boilerplate | aria-controls on the correction collapse button names both blocks; side-panel docblock says 340px | why: review 10 and 12, correction.blade.php:181, side-panel.blade.php:20
- P35 | enhance | hard | Row actions in tables at 390 (owner decision in STATUS) and one page-subtitle position | why: T041 open points; goal "consistent look"
- P36 | fix | hard | s1 back end: owner and admin checks (STATUS "Needs me": A-11, A-12, A-14 to A-17, DataTable actions, P16) | why: the back end is the next unfinished goal after m3; the app must not go into service before it
- P37 | chore | hard | m4-frontend-structure: the items listed under T040 in STATUS (dead JS, show-toast name, routes with no page, view regrouping) | why: GOALS.md m4 is the next planned row
