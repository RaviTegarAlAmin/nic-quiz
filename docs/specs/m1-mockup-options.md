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

---

# Round 2: options based on Arena (owner's pick, 2026-12-08)

The owner chose **Option B - Arena** as the base and gave two reference screenshots of a quiz
site he likes. He also said: **tone the colour down, because the same look must serve the admin
application**, not only students. Round 2 makes three new single-page options in that family.

## References (look at them first)
`.agentic/tmp/reference/ref-1-quiz-list.png` and `ref-2-exam-attempt.png` (local files, not in
git; open them with the Read tool). Take the *system*, never the brand, logo, copy or exact
layout:

- cream paper background with a faint dot grid; pure black lines; square corners;
- hard offset shadows with no blur; flat fills, no gradients;
- small uppercase monospace labels; heavy grotesk headings; big numerals;
- one highlight colour (lime) used sparingly for "selected / answered / key number", and one
  action colour (blue) for the primary button; everything else is black, white and paper;
- the exam screen: a timer block, a numbered question grid with answered / unanswered / current
  states and a legend, the question with large option rows, "Hapus pilihan / Kembali / Lanjut",
  and a "Selesai & Kirim" action.

Also read `docs/mockups/option-b-arena.html`: keep what made Arena work (the next exam as the
hero, big numerals, clear status, fast to scan) and drop the candy palette.

## Rules for all three
- Neutral base, **at most one accent plus one action colour**. Status colours (success,
  warning, danger) only on status tags, scores and alerts, never as decoration.
- It has to hold up on dense admin screens: tables, filters, forms, bulk actions.
- Same content rules as round 1: real Indonesian labels from the app, believable school data.

## The page (one HTML file per option, four sections, with jump links at the top)
1. **Dashboard Siswa**: Arena's dashboard in this option's look (hero for the next exam,
   statistics, active exams, averages per subject, latest scores).
2. **Halaman ujian** (taking an exam): timer, question navigation grid with states and legend,
   one multiple-choice question with an option selected, one essay question state, the
   navigation buttons and the submit action, the autosave status. From
   `resources/views/livewire/student/exam-attempt*.blade.php` and
   `resources/views/livewire/student/exam-attempt-component/*.blade.php`.
3. **Admin: Data Siswa**: the admin navigation, a short statistics row, the student table with
   search, class filter, import and export buttons, row selection with a bulk action bar,
   status tags, row actions and pagination, and the "Tambah siswa" form (as an open panel or
   modal) with a validation error shown. From `resources/views/livewire/admin/student/*.blade.php`,
   `resources/views/sidebar/admin.blade.php` and `resources/views/livewire/admin/dashboard/main.blade.php`.
4. **Komponen**: a compact sheet: buttons (primary, secondary, danger, disabled), tags, input
   states, a card, a table row, the empty state.

## The three options: same family, three positions on "how much Arena is left"
- **B1 - Kertas** (`option-b1-kertas`). *Closest to the references.* Keywords: cream paper,
  dot grid, pure black 2 to 3 px lines, square corners, hard black shadow, lime highlight,
  blue action, monospace uppercase labels, heavy grotesk. Raw, confident, a little retro.
- **B2 - Tinta** (`option-b2-tinta`). *The sober one, admin first.* Keywords: off-white and
  cool grey, ink-navy lines of 1.5 to 2 px, small 6 px radius, short 3 px offset shadow, the
  app's indigo as the only accent and action colour, selection shown as a tint, tighter
  density, tabular numerals. Brutalist structure with the volume turned down.
- **B3 - Lembut** (`option-b3-lembut`). *Keeps most of Arena's character.* Keywords: chunky
  rounded shapes (14 to 16 px radius), Arena's display numerals, navy outlines and hard navy
  shadow, soft blue-grey background, warm yellow as the single accent, colour blocks only in
  the student hero, calm white surfaces in the admin section. Friendly without being a toy.

## Deliverable and verification (each task)
`docs/mockups/<name>.html` and `docs/mockups/<name>.png` (html-shot at 1440, no overflow or load
warning, the PNG opened and looked at; a 390-wide render checked) and an entry in
`docs/mockups/README.md`. Options A and C of round 1 stay as they are; do not edit them.
