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

## Milestone: m2-ui-foundation | status: approved
Spec: `docs/specs/m2-ui-foundation.md`. Mockup: `docs/mockups/option-b2-tinta.html`.

- [!] T008 | chore | hard | Environment proof in the worktree: composer install, npm ci, npm run build, php artisan view:cache, php artisan test on in-memory SQLite (settings in phpunit.xml, no .env) | done when: all five commands and their output are in the report, `commands` in .agentic.json match what worked, and what cannot work here is written in docs/DECISIONS.md | blocked: approval gate refused the commit (secrets file hook, likely the test-only APP_KEY in phpunit.xml); review passed, work is uncommitted in the worktree
- [ ] T009 | feat | hard | Tokens and font: B2 values in tailwind.config.js and resources/css/tokens.css, Instrument Sans self-hosted through Vite, old palettes kept | done when: npm run build passes, the built CSS contains the token variables and the font files and no fonts.googleapis.com, view:cache passes | after: T008
- [ ] T010 | feat | hard | Gallery harness and student layout: ui/gallery page that includes per-part sections, render test that writes it to HTML, html-shot to docs/ui/gallery.png, docs/ui/README.md, components/layouts/student | done when: the render test passes, html-shot at 1440 and 390 reports no overflow or load warning, gallery.png shows the layout with the top tab bar | after: T009
- [ ] T011 | feat | hard | Components 1 (parallel parts A, B, C in the spec): actions and icons, form controls, display | done when: every listed component is in the gallery in all its states, render test passes, html-shot has no warning, gallery.png matches the B2 component sheet | after: T010
- [ ] T012 | feat | hard | Components 2 (parallel parts A, B, C in the spec): structure, overlays, exam | done when: every listed component is in the gallery in all its states, render test passes, html-shot has no warning, the exam section matches the B2 exam page, spec statement 6 holds | after: T011
- [ ] T013 | enhance | hard | Design pass over the whole gallery against the mockup: spacing, type scale, states, contrast, 390 width; fix what differs | done when: gallery.png beside option-b2-tinta.png shows no difference the report cannot justify, contrast of every text token pair is listed and at least 4.5:1 | after: T012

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

