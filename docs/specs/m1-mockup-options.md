# Spec: m1-mockup-options

## Goal
Give the owner several clearly different design directions for a new NIC-Quiz look, as FigCraft
mockups, to choose from. Keep it minimal: a small shared foundation, then one screen per option.
This milestone is also the first real run of the agentic toolkit in this repo.

## Where
- FigCraft file **"Nic-Quiz New Mockup"**, already open in the owner's FigCraft window. Reached
  with `.agentic/scripts/figcraft.py` (window mode). Do not create another file.
- One page per task: `Foundations`, `Option A - Tenang`, `Option B - Fokus`, `Option C - Rapor`.
  The empty `Page 1` may be renamed to `Foundations`.

## The screen every option shows
The student dashboard ("Dashboard Siswa"), desktop, one frame 1440 x 900 (taller if the content
needs it). Take the real content and labels from the code, in Indonesian as the app has them:
`resources/views/livewire/student/dashboard/*.blade.php`, `resources/views/sidebar/student.blade.php`,
`app/Livewire/Student/Dashboard/*.php`, `app/Services/Dashboard/Student/StudentDashboardService.php`.
It contains: navigation (Dashboard, Exams, Grades, Classrooms, profile, logout), exam statistics
(upcoming, active, finished), the list of active exams, average scores, latest scores. Use
believable sample data (course names, exam titles, dates, scores), no lorem ipsum.

## Foundations (T001), minimum only
1. Review settings: `design.configure` with grid 4, radii 8 / 12 and a pill, brand colours from 3.
2. Font: Figtree if FigCraft has it (`file.fontReport` / warnings tell); otherwise Inter. Say which.
3. Variables, one collection `Theme` with **three modes: `A`, `B`, `C`** so each option can have
   its own tone while sharing components. Semantic names only, about 12 colours:
   `bg/page`, `bg/surface`, `bg/subtle`, `text/primary`, `text/muted`, `text/on-accent`,
   `border/default`, `accent/default`, `accent/subtle`, `status/success`, `status/warning`,
   `status/danger`. Mode A takes the app's current palette from `tailwind.config.js` (cream
   `#F4F1DE`, indigo `#6546E0`, sage, sand, terracotta). Modes B and C start as copies of A; the
   option tasks set their own values.
   A second collection `Scale` (one mode): spacing 4, 8, 12, 16, 24, 32 and radius 8, 12, 999.
4. Components, each built once with auto layout and colours bound to the variables:
   `Button` (variants Primary, Outline), `Input`, `Card`, `Nav item` (variants Default, Active),
   `Tag` (variants Success, Warning, Danger, Neutral), `Stat` (label, number, small icon slot).
   Nothing else. No icon library: a simple shape placeholder for icons is enough.
5. Lay the components out on the `Foundations` page with a title and short labels.

## Options (T002 to T004)
Each on its own page, built from **instances** of the foundation components, with the page's
main frame set to its `Theme` mode. An option may add a local component if its layout needs one
that the foundations lack; say so in the README. The three must differ in layout idea,
hierarchy and tone, not only in colour:

- **A - Tenang (calm evolution).** Mode A, the current palette. Left sidebar, card grid.
  The familiar structure, cleaned up: clear hierarchy, consistent spacing, flat surfaces
  (no gradients, no decorative circles). This is the baseline the others are compared with.
- **B - Fokus (task first).** No sidebar: a top navigation bar. The next exam is the hero
  (title, course, time left, a "Mulai" button); statistics become one compact row; scores are a
  plain table. Mode B: near-white and ink, indigo as the single accent.
- **C - Rapor (report card).** A slim icon rail instead of a sidebar, two dense columns. The
  emphasis is progress: average score per course as horizontal bars, latest scores with trend,
  exams as a compact list. Mode C: warm paper background, sage as the accent, terracotta only
  for warnings.

## Component sheet per option (added by the owner, 2026-12-08)
The owner wants to compare the options element by element. So each option page has **two**
frames side by side: the dashboard frame above, and to its right a frame
`Components - <option name>` (1440 wide) showing this option's own version of:

1. **Navigation bar**, complete: A the left sidebar, B the top bar, C the icon rail. With the
   real menu of the student role, the active state, and the profile / logout area.
2. **Data table**: title, search input, a filter or action button, header row, at least five
   rows of believable data with a status tag column and a row action, and pagination. Take the
   columns from a real table in the app (`resources/views/livewire/data-table.blade.php`,
   `resources/views/livewire/admin/student/index-student-data-table.blade.php`, or the grades
   tables under `resources/views/livewire/grade/`).
3. **Dashboard cards**: a stat card, an exam card with its action (title, course, time, status,
   "Mulai" button), and a score card (latest scores or average per course).
4. **Buttons, tags and a form input** as this option styles them.

Label each group. Where an option needs an element the Foundations lack (table, top bar, rail,
exam card, bars), build it as a component on the option's own page, named with the option's
letter (`A/Table row`, `B/Top bar`), and use instances of it in the dashboard frame. The same
elements must be recognisable across the three sheets, so the owner can compare like with like.

Screenshots per option: `docs/mockups/<name>.png` (dashboard) and
`docs/mockups/<name>-components.png` (component sheet).

## Out of scope
Other screens, mobile, dark mode, prototyping links, any change to application code.

## What goes into git (each task)
`docs/mockups/<name>.png` (screenshot) and `docs/mockups/README.md` (file and page names, main
frame ids, what the option is, foundations list). These documentation files are explicitly
requested by the owner.

## Verification (each task)
`figcraft.py cmd design.audit '{"scope":"page"}'` on the task's page with no finding of severity
high, and the screenshot saved and looked at.
