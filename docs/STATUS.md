# Status

Updated 2026-12-09 by the planner (handoff). Read `docs/DECISIONS.md` for the why.

## Now
- `main` is several commits ahead of `origin/main` and **not pushed on purpose**: a push to `main` deploys to production (`.github/workflows/ci.yml`).
- m2-ui-foundation is merged (B2 Tinta tokens, font, student layout, 36 components, tests). The gallery has no route; it is rendered by `tests/Feature/UiGalleryTest.php` and shown in `docs/ui/gallery.png`.
- The development stack runs from this checkout: `docker compose -p nicquiz ps`. App on port 8080, Vite on 5173 (LAN `10.0.0.235`, Tailscale `100.118.1.75`). Guide and logins: `docs/dev-container.md`. Seeding a fresh database takes about 25 minutes.
- Product documents (audit, PRD, ERD with `erd.html`, ARD, TRD) are on branch `agent/d1-product-docs` (pushed, not merged), worktree `/home/reidgear/projects/.worktrees/nic-quiz/d1-product-docs/docs/product/`. The owner is reading them.
- The task runner was started on m3 on 2026-12-09: `.agentic/scripts/run.sh status`.
- m3: T037 done (2026-12-10): teacher grades list and correction page on the staff layout, correction uses the exam page's Quill/KaTeX viewer (no new query), 16 screenshots. Left for T040: unused stub `livewire/grade/teacher/data-table.blade.php` (class `Grade\Teacher\DataTable` never mounted). Owner: "Nilai Ujian" recalculates hand-set essay scores without asking (confirm?); add `orderBy('id')` to both attempt queries so list and correction order are guaranteed. T038 done (2026-12-10): admin dashboard and classrooms (both panels, four tabs, forms) on the staff layout and x-ui, skeleton placeholders, F-33 fixed, 37 screenshots; fixed `EditHomeroomTeacher` reading `teacher_id`. Owner: `IndexRightPanel::homeroomTeacherEdited` should also set `teacher_id`; duplicate delete toast is deduped in the view by a 1 s guard (remove one of the two dispatches in `DeleteClassroom`/`IndexRightPanel::classroomDeleted` for good); `AddClassroom`/`EditClassroom` redirect to missing route `admin.classrooms.index` (unused, T040); `AdminDashboardService` occupancy is integer division on SQLite only; focus behaviour not tried in a browser. T039 done (2026-12-10): admin students and teachers on x-ui (side panels, upload drop zone, confirm, pagination via WithPagination; 19+10 tests; screenshots docs/ui/pages/admin-students*, admin-teachers*). Students differs from mockup: no search, status filter, bulk bar (no server support). Owner: student counts in toolbar go stale after add/delete (parent loads them only on class change). Next: T040. T031 done (2026-12-10): Livewire attempt page, its 5 components, 6 views and `components/layouts/app` removed; test shows the old URL is 404. `exam-attempt-app.js` is still unreferenced. T021 done (2026-12-10): 7 unused stub views deleted (`components/student/grade-card`, six `components/exam-attempt/submit/*`). Next: T031. Left for m4/T040: `student/dashboard-ppdb` (on `layout.main`, branch in `DashboardController`), `test.blade.php`, `livewire/grade/index` (check `GradeIndex` route), `StudentsTable` (unreferenced), `exam-attempt-app.js` (unreferenced), `components/response/no-data` and `components/alert/default-password` (not searched); old components used by teacher/admin stay until T040. T020 done (2026-12-10): `exam-attempt.js` testable with `node --test tests/js/exam-attempt.test.mjs` (16 tests; F-3 to F-7, F-9, F-10), autosave badge, session-expired alert, submit states, confirm dialog, 26 screenshots. Open: `sessionExpired` stays after a successful submit (cosmetic); 6 unused files in `components/exam-attempt/submit/` and `exam-attempt-app.js` (not a Vite entry) for T021; no npm script for the Node tests. Next: T021. T019 done (exam attempt page on components/layouts/exam, compact timer, live progress, one answered rule in `app/Support/Exam/AnswerText.php`, 8 screenshots; closed by the planner, next T020). T032 done (teacher and admin render tests, 26 before screenshots; `exams.show` is a stub). T014 to T018 done (T018: grades and classroom pages, 12 screenshots in docs/ui/pages; next task T019) (T015: guest layout, login, student profile, toast region, confirm; T016: student dashboard, skeleton placeholder, empty-state crash fixed in `AverageScores.php`, 25 render tests). T033 done: `components/layouts/staff` (teacher and admin menus, aria-current), profile on it, `ui.table-toolbar/search/filter/bulk-bar/file-drop` in the gallery (section `staff`); `profile-staff` deleted. T034 done: teacher dashboard (real data only) and classrooms page on the staff layout, 16 screenshots in docs/ui/pages. T035 done: teacher exam list, new exam, detail and assignments on the staff layout. T036 done: exam edit and question editor on the staff layout, Quill and KaTeX bundled (no jsdelivr), delete behind confirm, 8 screenshots. Next: T037. T017: exam list and result rebuilt on real data only (no reference answer, Q-F2 open). Next task: T018. Found: the classroom view crashes when a teaching has a schedule (`$schedule['code']`), for T018 B.

## Next
1. m3 is approved (owner, 2026-12-09) and covers every role: student T014 to T021 and T031, teacher and admin T032 to T041 (page tables, rules 9 and 10 and the parts are in `docs/specs/m3-student-pages.md`). The first run was started on 2026-12-09 with the default cap of 5 tasks. Rule 8: the owner said yes on 2026-12-09, T031 removes the unused Livewire attempt page.
2. Not done before this run: the toolkit fixes in `agentic-coding-master/docs/STATUS.md` "Next" (the runner must survive a session that ends early; m3 has 19 tasks, more than the default cap of 5 per run: four runs, or a higher cap).
3. Back end after m3 (s1, e1, g1, r1); m5 and m6 are folded into m3. The TRD roadmap order is parked.
4. Owner keeps reading `docs/product/` on branch `agent/d1-product-docs` and answers its open questions; merge that branch when the owner says so. Delete branch `agent/c1-dev-container` and its worktree (its work is in `main`).

## Blocked
- Nothing.

## Needs me
- T019 open points from its review (not blocking): `ui.progress` leaves out " dari {max}" in aria-valuetext when max is 100; `exam-attempt.js` still logs the questions to the console (T020 removes it); the compact timer in the gallery was not checked by eye.
- T016 back end, for s1: `StudentDashboardService` selects `t.name` and `c.name` under one name, lists every course not just the student's class, selects `et.start_at` instead of `ea.start_at`, and `firstOrFail()` 404s a student whose class has no teaching; `StudentExamController.php:106` has `dd('gagal')` and `startAttempt` does not check `published` (the dashboard now hides unpublished rows). The dashboard has no hero card for the next exam (no data for it).
- T017 back end, for s1: `StudentExamController::result` could load `question.options` to show the chosen option; `ExamController::indexStudent` (line 58) is dead code returning `exam.student` without its data; `$answers`, `$mcqQuestions`, `$essayQuestions` are unused by the result view; `result()` does not check the assignment status (a hand-typed URL on a running exam says it has ended).
- T018 back end, for s1: `Student\Classroom\Index::mount()` crashes for a student with no class (`$classroom->toArray()` on null); classroom schedule shows only a count because day and time need the period loaded; grades `search()` text is read back from `$searchDescription` by the view, a property for the term would be cleaner.
- Do not put the app in service before s1: any student can open another student's attempt and see the answer key (audit auth A-11, A-12); teachers can change other teachers' exams (A-14 to A-17); admin Livewire actions have no admin check (P16).
- T035 back end, for s1 (review, security review): `DataTable` actions `delete`, `publishExam`, `changeStatus` accept any assignment id with no owner check and `$modelId` is not `#[Locked]`; `ExamAssignmentController::index` and `AssignClasses` (`toggleAssignedTeaching`, `assignExam`) have no owner check; `ExamController::destroy` and `show` do not authorize; `AddExam::courseId` is only `required`; `changeStatus` status is not validated. All pre-existing, outside the view-only task. Also: `StudentsTable` renders the broken `livewire.data-table` (T040 candidate); ask whether "Hentikan"/"Jalankan" need a confirm too.
- Decide when `main` may be pushed (it deploys). The production server's `git pull` may fail since history was rewritten on 2026-12-08; check the Actions run of the last push.
- Approve or refuse: remove `predis/predis` and `laravel/sail`; add `mews/purifier` (TRD R-13); new folder `app/Actions/` (ARD-4).
- Look at the dev site in a browser: nobody has clicked through it; it was checked with curl only. Essay scoring needs `OPEN_AI_API_KEY` in the host environment.
- Proposals waiting in `docs/TASKS.md` (P20 to P25 here, P26 to P31 on the documents branch); P25 was tested and is wrong.
- `npm audit`: lodash-es (high), katex, quill; not from m2.
- Other clones of this repo must be re-cloned or reset: history was rewritten on 2026-12-08.
- Back end, for s1: profile allows passwords up to 24 (`UserController.php:25`) but login accepts 16 (`AuthController.php:32`); login reports unknown account and wrong password under different keys and timing; a failed login drops the typed username (no `withInput()`).

- T033: `exam-attempt-app.js` and `question-editor-app.js` still import Lucide and look dead (T036/T040 to remove); `exam-attempt/layout.blade.php` still loads Alpine from jsdelivr (T040); `docs/ui/README.md` lacks the `staff` gallery section and the profile shot rows.
- T032 front end: `exams.show` renders only "Exam Detail Here"; admin-classrooms overflows 16px on the old page; admin dashboard "Isi" is 0% on SQLite (integer division in the query, check on MySQL).

- T034 OPEN: dashboard cards removed because the controller passes no data for them: "Ujian Berlangsung" with participant counts, average-score chart per class, total student count, exam-start notification (back end, later). Classroom page: empty "Jadwal" and "Kode" labels removed (course code kept as a tag); "TTL" column is now "Tanggal lahir" (no birthplace stored). Dead `livewire/classroom/teacher/classroom-data-table.blade.php` and `ClassroomDataTable` class: remove in T040. At 390 dashboard exam titles wrap tight (T041).

- T036 OPEN: `question-editor-app.js` is dead (T040); `components/rich-editor` still uses `editor-btn` and `icons/editor/*`; jsdelivr remains in `components/teacher/exam/add-question`, `livewire/question/add-question`, `exam-attempt/layout`, `layout/main` (T040). Back end: autosave controller has no owner check; deleting a temp question while an autosave is in flight leaves the new row on the server. Not checked in a browser: focus returns to "Tambah Pertanyaan" after delete confirm, formula tooltip stays inside the card.

## Not verified yet
- Dev stack: editing a Blade file and seeing it change, the queue doing a job, a second checkout beside the first, tests on MySQL.
- m2 components in a real browser: focus traps, Escape, toasts, 390 width by eye.
- `erd.html` clicked through.
- T015: toast pause (P22), confirm focus return (P23) and the `layout/main` sidebar change were checked by reading and markup tests only, not in a browser. `php artisan test --compact` printed 97 warnings while `vendor/bin/phpunit` was clean; cause not found.

## Last unattended run
2026-12-09 16:39, branch `agent/m3-student-pages`
- T019 feat: blocked (10.6 min, $3.9009)
- T032 chore: done (10.4 min, $3.4093)
- T033 feat: done (15.0 min, $7.0893)
- T034 feat: done (8.3 min, $4.9492)
- T035 feat: done (14.6 min, $8.2)
- T036 feat: done (15.4 min, $5.5966)
- total: $33.15
- left in this milestone: 8 open, 1 blocked
- blocked: T019 (see docs/TASKS.md and 'Needs me' above)
