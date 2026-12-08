# m3-student-pages: every student page on the B2 components

## Goal
Rebuild the look of every page a student sees, using only the m2 components and tokens, and move
those views into the target structure from `docs/specs/m2-ui-foundation.md`.

## Pages
| Page | Route | View today |
|---|---|---|
| Login | `login` | `auth/loginform.blade.php` |
| Dashboard (5 Livewire parts) | `student.dashboard` | `livewire/student/dashboard/*` |
| Exam list | `student.exams.index` | `exam/student.blade.php` |
| Exam attempt (Livewire, the live one) | `exams.attempt` | `livewire/student/exam-attempt.blade.php`, `exam-attempt-component/*`, `components/exam-attempt/*` |
| Exam result | `student.exams.result` | `exam/student-result.blade.php` |
| Grades | `student.grades.index` | `livewire/student/grade/index.blade.php` |
| Classroom | `student.classrooms.index` | `livewire/student/classroom/*` |
| Profile (all roles use it) | `user.profile` | `user/profile.blade.php` |

## Behaviour
1. Views only. Routes, controllers, Livewire classes' public API, validation, queries and the
   exam JS behaviour (autosave, timer, submit states) stay as they are. A needed server change
   is asked for under OPEN, not made.
2. Student pages use `components/layouts/student`; the exam attempt uses a new
   `components/layouts/exam` (no navigation, timer always visible). The profile page keeps
   working for teacher and admin: it takes the layout of the role that opens it.
3. No raw colour, spacing or shadow classes that duplicate a component: if a page needs
   something the component set lacks, the component is extended (and added to the gallery).
4. Every page is checked at 1440 and 390 wide from a render test with factory data (empty, one
   item, many items; for the exam: unanswered, answered, flagged, time nearly up, each submit
   state). Screenshots go to `docs/ui/pages/`.
5. Loading placeholders (`*-placeholder.blade.php`) use the skeleton component.
6. The old controller-based exam attempt (`exam-attempt` routes, `exam-attempt/main.blade.php`,
   `exam-attempt/layout.blade.php`) is not rebuilt. Removing it is proposed, not done.
7. When a page is done, view files it no longer uses are deleted in the same task, after a
   search shows no other user.

## Out of scope
Teacher and admin pages; new features the mockup shows but the app lacks; back-end namespaces.

## Open questions
- Mockup extras with no back end (streak chip, flag-a-question if not implemented): shown only
  if the data exists today; otherwise left out and listed under OPEN.
