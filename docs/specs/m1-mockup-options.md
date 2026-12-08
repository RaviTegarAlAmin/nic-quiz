# Spec: m1-mockup-options

## Goal
Give the owner three clearly different design directions for a new NIC-Quiz look, each as one
single-page HTML mockup, to choose from before anything is expanded or built. This milestone is
also the first real run of the agentic toolkit in this repo.

## History
T001 built a Foundations page in FigCraft (see `docs/mockups/README.md`). The options were then
moved to HTML (owner's decision, 2026-12-08) so they can be built with the PC off. The FigCraft
foundations are reference only; the HTML options are free to choose their own palette and type.

## Deliverable per option
One self-contained file `docs/mockups/<name>.html` plus its screenshot `docs/mockups/<name>.png`
(1440 wide, full page), and an entry in `docs/mockups/README.md`. Follow
`.agentic/core/roles/designer.md`, HTML route, **including the design skills**.

The single page has two parts, top to bottom:

1. **The student dashboard ("Dashboard Siswa")** as a working-looking screen with its
   navigation: exam statistics (upcoming, active, finished), the active exams with their action,
   average scores, latest scores. Real labels in Indonesian as the app has them; take content
   from `resources/views/livewire/student/dashboard/*.blade.php`,
   `resources/views/sidebar/student.blade.php`, `app/Livewire/Student/Dashboard/*.php` and
   `app/Services/Dashboard/Student/StudentDashboardService.php`. Believable sample data
   (Indonesian school subjects, exam titles, dates, scores), no lorem ipsum.
2. **A component sheet ("Komponen")** below it, with labelled groups, showing this option's own
   version of the same elements so the owner can compare like with like across the three files:
   - navigation bar, complete, with the student menu (Dashboard, Ujian, Nilai, Kelas), the
     active state, and the profile / logout area (already visible in part 1: show its states);
   - a data table: title, search input, a filter or action button, header, at least six rows
     with a status tag column and a row action, pagination. Columns from a real table in the
     app (`resources/views/livewire/data-table.blade.php`, the grade tables under
     `resources/views/livewire/grade/`, or the admin student table);
   - dashboard cards: a stat card, an exam card with its action (title, course, time, status,
     "Mulai" button), a score card;
   - buttons (primary, secondary, danger, disabled), tags (success, warning, danger, neutral),
     a form input with label, help and error state, and one empty state.
   Small interactions that sell the feel are welcome (hover, focus, a tab switch); no backend.

## The three directions
What NIC-Quiz is: an online exam system for a school (students, teachers, admin), with automatic
essay scoring. Students come here to take exams and see scores. The three options must differ in
layout idea, hierarchy, typography and tone, not only in colour.

- **A - Tenang** (`option-a-tenang`). *Calm study desk.* Keywords: warm paper, ink, editorial
  serif headings, quiet, generous whitespace, thin rules, soft cream and deep indigo, focus
  before an exam. Left sidebar. The evolution of the current cream-and-indigo app, grown up.
- **B - Arena** (`option-b-arena`). *Quiz-game energy.* Keywords: bold colour blocks, chunky
  rounded shapes, thick outlines with hard offset shadows, big numerals, streaks, badges,
  progress rings, playful but still legible and fast for a student in a hurry. Top navigation;
  the next exam is the hero.
- **C - Rapor** (`option-c-rapor`). *Precise academic report.* Keywords: data-dense, strict
  grid, tabular numerals, hairlines, score bars and small trend lines, neutral paper with one
  accent, compact, trustworthy like a printed report card. Slim icon rail, two dense columns.

## Out of scope
Other screens, dark mode, any change to application code, publishing the mockups anywhere.

## Verification (each task)
`html-shot docs/mockups/<name>.html docs/mockups/<name>.png 1440` with no overflow or load
warnings, the PNG opened and looked at, and a second render at 390 wide checked (not committed).
These files in `docs/mockups/` are explicitly requested by the owner.
