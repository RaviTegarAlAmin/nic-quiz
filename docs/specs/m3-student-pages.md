# m3-student-pages: every student page on the B2 components, with its UI and UX defects fixed

## Goal
Every page a student sees is rebuilt from the m2 components and tokens
(`docs/ui/README.md`, mockup `docs/mockups/option-b2-tinta.html`), the front-end defects the
audit found on those pages are fixed on the way, and the views move into the target structure
of `docs/specs/m2-ui-foundation.md`. The back end is not touched: the owner's order
(2026-12-09) is the mockup on every page first, back-end milestones after.

## Pages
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

## Rules
1. **Front end only.** Blade views, Blade components, CSS and the page's JavaScript may
   change. Routes, validation, queries, policies, models, migrations and what the server
   stores do not. Two exceptions: a controller or Livewire class may pass a value it already
   has to its view (for example the server's current time), and rule 8. Anything else that
   needs the server is written under OPEN and left.
2. Student pages use `components/layouts/student`; the exam attempt uses a new
   `components/layouts/exam` (no navigation, timer always visible). The profile page keeps
   working for teacher and admin: it takes the layout of the role that opens it.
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

Not in this milestone (server side, later milestones): question HTML is printed raw (F-2,
needs a cleaner on the server); the server does not enforce the time limit or the exam window;
who may open which attempt or result. The exam page must not make any of these worse.

## How it is checked
- Render tests with factory data for every page: empty, one item, many items; for the exam:
  unanswered, answered, flagged, time nearly up, each submit state, a failed save. Each test
  writes HTML; `html-shot` at 1440 and 390 reports no overflow or load warning; screenshots go
  to `docs/ui/pages/` (and `docs/ui/pages/before/` from T014).
- The exam JavaScript is tested where the behaviour is (F-3 to F-7, F-9): a small test
  harness for `exam-attempt.js` run with Node (the autosave list, the countdown from server
  time, submit at zero, save on pagehide), with the request function replaced by a fake. If
  that needs a dev dependency, name it under OPEN and use plain `node --test` if possible.
- `npm run build`, `php artisan test`, the lint command of `.agentic.json` pass.
- The built page for the exam route contains no `cdn.jsdelivr.net` and no `fonts.bunny.net`.
- The owner looks at the pages on the dev site (`docs/dev-container.md`) after the merge;
  agents do not start the full stack (its first seeding takes 25 minutes).

## Out of scope
Teacher and admin pages (m5, m6); features the mockup shows but the app lacks; any back-end
rule; the front-end folder cleanup beyond the student views (m4).

## Open questions
- Mockup extras with no back end (streak chip, flag-a-question if not stored): shown only if
  the data exists today; otherwise left out and listed under OPEN.
- Q-F2 (owner): may a student see the reference answer and the correct option on the result
  page? Until answered: no.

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
