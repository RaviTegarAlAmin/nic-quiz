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

## Milestone: d1-product-docs | status: done
Spec: `docs/specs/d1-product-docs.md`. Documents only, no application code.

- [x] T024 | docs | hard | Audit of the repo as it is (parallel parts A, B, C in the spec, then frontend.md): docs/product/audit/auth.md, data.md, backend.md, frontend.md | done when: the four files exist, every finding has file:line and a severity, auth.md has the table of every route and Livewire action with its guard, the reviewer's sample of twenty findings per file holds
- [x] T025 | docs | hard | PRD: docs/product/PRD.md - roles, jobs per role marked works / works with defects / missing, open questions with a recommended answer, out of scope | done when: every "defect" and "missing" points to an audit finding or says why it is new, at most 4 pages | after: T024
- [x] T026 | docs | hard | ERD: docs/product/ERD.md (today, problems, target with roles on one users table, migration path) and docs/product/erd.html (Today and Target views, self-contained) | done when: erd.html matches ERD.md table for table, html-shot at 1440 and 390 has no overflow or load warning, erd-today.png and erd-target.png are committed | after: T024
- [x] T027 | docs | hard | ARD: docs/product/ARD.md - one record per decision listed in the spec, each with options, recommendation and consequences | done when: all nine decisions have a record with status proposed, each cites the audit findings it answers | after: T025, T026
- [x] T028 | docs | hard | TRD and roadmap: docs/product/TRD.md, docs/product/README.md, roadmap milestones added to docs/GOALS.md as planned | done when: every requirement names its source and its check, the roadmap places m3, auth with P16, the role and schema change, the scoring queue and m4 to m6, no document contradicts another | after: T027
- [x] T029 | docs | hard | ARD-9 rewritten for containers (owner's decision, see the spec section 'ARD-9, second round'): FrankenPHP app image, queue and scheduler from the same image, MySQL 8 and Redis in compose, HTTPS and reverse proxy, deploy by image with tests and a backup first; TRD requirements and roadmap row o1 updated to match; Q-D5 answered yes | done when: ARD-9 has the context, the decided parts marked accepted and the still-open parts with options, TRD section 3 row 2 and its requirements match it, README summary line 9 still holds, no document contradicts another | after: T028

## Milestone: m3-student-pages | status: proposed
Spec: `docs/specs/m3-student-pages.md`. Starts after m2 is merged. Parts are written into the spec when m2 lands.

- [ ] T014 | chore | hard | Page render harness: factories or seed data for a student with classes, exams in each state and grades; a render test per student route writing HTML for html-shot | done when: every route in the spec's table renders in the test and has a screenshot of its current look in docs/ui/pages/before/
- [ ] T015 | feat | hard | Login page and profile page on the B2 components | done when: render tests pass, screenshots at 1440 and 390 have no warning, teacher and admin still open the profile page in a test | after: T014
- [ ] T016 | feat | hard | Student dashboard on the student layout (parallel parts: active exams, average scores, status cards with latest scores, main with placeholder) | done when: render tests pass for empty, one and many items, screenshots at 1440 and 390 have no warning | after: T014
- [ ] T017 | feat | hard | Exam list and exam result | done when: render tests pass for each exam state and for pass, remedial, fail and ungraded results, screenshots have no warning | after: T014
- [ ] T018 | feat | hard | Grades and classroom pages | done when: render tests pass for empty and filled, screenshots have no warning | after: T014
- [ ] T019 | feat | hard | Exam attempt 1: exam layout, timer, navigation, question grid | done when: render tests pass for unanswered, answered, flagged and time nearly up, screenshots have no warning, resources/js/exam-attempt.js behaviour unchanged (report lists every selector or event the view must keep) | after: T014
- [ ] T020 | feat | hard | Exam attempt 2: question card, answer types, autosave badge, all submit states | done when: render tests pass for each answer type and each submit state, screenshots have no warning | after: T019
- [ ] T021 | chore | boilerplate | Remove student view files nothing uses any more; list what is left for m4 | done when: a search shows no reference to each deleted file, view:cache and the render tests pass | after: T015, T016, T017, T018, T020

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

### After d1-product-docs (proposed 2026-12-09)
Recommended order: P26, P27, P28, P29, P30, P31, then o1, s1, e1 from `docs/GOALS.md` (roadmap in `docs/product/TRD.md` section 3), then P16, P24, P25
- P26 | docs | boilerplate | Add `courses.pass_mark` (depends on PRD Q-8) to ERD 3.3, erd.html Target view, ERD section 4 g1 list, TRD row 6 and GOALS g1; close the open point at TRD.md:154 | why: R-28 needs it, so g1's "done when" cannot be met (code review 3)
- P27 | docs | boilerplate | Add PRD S-12 as A-36 in audit/auth.md with a severity, give the other new PRD gaps (S-4, S-11, T-14, T-15, H-2, AD-11) a severity, update the README count | why: spec rule 4 (code review 4)
- P28 | docs | boilerplate | Cut TRD to 5 pages (point R-45, R-50, R-51 checks at ARD-9, shrink section 4) and trim ERD 3.2 | why: spec length limits; TRD about 4100 words (code review 2)
- P29 | docs | boilerplate | Small doc fixes: ARD.md:603-604 say composer.json:12 ^8.3 must be raised to ^8.4 (owner approval); erd.html grades box and relation mention the refusing key; auth.md line refs A-12 (ExamAttempt.php:151,153), A-2 (AddStudent.php:77), A-17 (QuestionEditorController.php:113-114) | why: code review 5, 6; security review 3
- P30 | docs | boilerplate | Audit finding (minor) for the hard-coded Excel sheet-protection password, and a TRD requirement to move it to config or drop it | why: StudentsExport.php:235, TeachersExport.php:202 (security review 2)
- P31 | chore | boilerplate | Toolkit: the runner's usage-log commit must not stage `_ide_helper*.php` | why: a25db00 committed the stub; DECISIONS 2026-12-08 (code review 1)
- Still open from earlier batches: P16 (hard, fits s1), P18, P20 to P25.

