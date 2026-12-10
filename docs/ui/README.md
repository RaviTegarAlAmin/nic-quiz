# UI gallery (B2 "Tinta")

The gallery shows every design-system component in every state, inside the student layout, with
the app's own Indonesian content. Compare it with `docs/mockups/option-b2-tinta.html`.

It has no route and no menu link, so it cannot be opened in production. It is rendered by a test.

## How to render

Run in an agent worktree or a local checkout (never against a real database):

```
npm run build                                   # Tailwind picks up classes used in the views
vendor/bin/phpunit tests/Feature/UiGalleryTest.php
html-shot storage/app/ui/gallery.html docs/ui/gallery.png 1440
html-shot storage/app/ui/gallery.html storage/app/ui/gallery-390.png 390
```

The test writes `storage/app/ui/gallery.html` (ignored by git). It is a standalone file: the built
CSS is inlined with its font URLs pointing at `public/build`, Livewire's script (which starts
Alpine) loads from `vendor/`, and the `app.js` module is left out because browsers refuse module
scripts from `file://`. `html-shot` must report no overflow and no failed load at both widths.
Commit only `docs/ui/gallery.png` (1440).

## Pages

`tests/Feature/StudentPageRenderTest.php` renders every student route of
`docs/specs/m3-student-pages.md` with factory data (a student in class 8.2 with classmates, four
subjects, an exam in each assignment state and graded results) and, after `npm run build`,
writes each page to `storage/app/ui/pages/<page>.html` the same standalone way as the
gallery (the built `app.js` is inlined as a module; CDN links stay as the page has them).

```
npm run build
vendor/bin/phpunit tests/Feature/StudentPageRenderTest.php
html-shot storage/app/ui/pages/<page>.html docs/ui/pages/<page>-1440.png 1440
html-shot storage/app/ui/pages/<page>.html docs/ui/pages/<page>-390.png 390
```

`docs/ui/pages/` holds the rebuilt pages at both widths. The login pages use
`components/layouts/guest` (no navigation, stylesheet only); toasts in every layout come from
`components/ui/toast-region` (bad and warn stay until closed, ok and info pause on hover and focus).

`tests/Feature/TeacherPageRenderTest.php` and `AdminPageRenderTest.php` do the same for every
teacher and admin route of the spec, each as its own role (a teacher with two subjects in three
classes, an exam with every question type, assignments in each state and attempts to correct;
an admin with five classes, students, teachers and a timetable). They write
`storage/app/ui/pages/before/<page>.html`, shot as `docs/ui/pages/before/<page>-<width>.png`.

`docs/ui/pages/before/` holds the pages as they were before m3 (T014, T032), at both widths. Pages on
the old `layout.main` scroll inside a full-height box, so their screenshot shows the first
screen only.

## Files

| File | What it is |
| --- | --- |
| `resources/views/components/layouts/student.blade.php` | Student layout: top tab bar (Dashboard, Ujian, Nilai, Kelas), profile menu, skip link, toast area; tabs collapse into a Menu button below `md` |
| `resources/views/ui/gallery.blade.php` | Gallery page; includes each section with `@includeIf`, so a missing section is skipped |
| `resources/views/ui/gallery/<part>.blade.php` | One section per part, owned by that part's task |
| `resources/css/tokens.css`, `tailwind.config.js` | B2 tokens (CSS variables and Tailwind theme values) |
| `tests/Feature/UiGalleryTest.php` | Render test that writes the HTML file |

### Type scale

Use the named sizes, never `text-[13px]`. B2 steps (`tailwind.config.js` `fontSize`, size only,
line height from the page or a `leading-*` class) plus Tailwind's own `sm`, `lg`, `xl`, `2xl`:

| Class | px | For |
| --- | --- | --- |
| `text-caption` | 12.5 | tags, table heads, meta under a name |
| `text-meta` | 13 | help text, small labels, card footers |
| `text-small` | 13.5 | small buttons, alerts, pagination |
| `text-sm` | 14 | field labels, table cells |
| `text-control` | 14.5 | buttons, tabs |
| `text-body` | 15 | body text, inputs |
| `text-lead` | 17 | answer options, scores |
| `text-lg` | 18 | card titles |
| `text-question` | 19 | question text |
| `text-xl` | 20 | dialog titles |
| `text-2xl` | 24 | section titles |
| `text-title` | 28 | page title |
| `text-display` | 40 | countdown |
| `text-figure` | 46 | stat numbers |
| `text-clock` | 52 | exam timer |

### Text contrast

Every B2 text colour (`ink`, `ink-2`, `indigo-text`, `ok`, `warn`, `bad`, `idle`, and white on the
fills) is at least 4.5:1 on every B2 surface (`sheet`, `ground`, `head`, `tint`, `tint-2`, the
status backgrounds, `rule-soft`); the lowest is `bad` on `tint-2`, 4.50. `indigo` (#6546E0) is for
fills, borders and icons only: as text it is 4.28:1 on `tint-2`, so text in indigo uses
`indigo-text`. Disabled controls use `ink-2` or `idle`, which also pass; loading tables and
pagination dim to 50% opacity while busy.

### Student layout

`<x-layouts.student title="Ujian" active="ujian">...</x-layouts.student>`

- `title`: page title. `active`: `dashboard`, `ujian`, `nilai` or `kelas` (default: from the route).
- `student-name`, `classroom-name`: default to the signed-in student and their class.
- Slots: `head`, `scripts`, `toasts` (extra markup in the toast area).
- Toasts: `$dispatch('toast', { type: 'ok', message: 'Jawaban tersimpan.' })`, type `ok`, `warn`,
  `bad` or `info`. Session flashes `success` and `error` show on load.

## Gallery sections

| Section file | Title | Components | Task |
| --- | --- | --- | --- |
| `foundations` | Dasar | colour tokens, type scale, lines, radius and shadow, layout parts | T010 |
| `actions` | Tombol dan ikon | button, link-button, icon-button, icon | T011 A |
| `forms` | Formulir | field, input, textarea, select, checkbox, radio | T011 B |
| `display` | Tampilan data | card, tag, score-badge, stat, progress, avatar, empty-state, skeleton | T011 C |
| `structure` | Struktur | tabs, table, pagination, alert | T012 A |
| `overlays` | Lapisan | modal, confirm, side-panel, dropdown, toast | T012 B |
| `exam` | Ujian | exam/timer, countdown, question-grid, option, question-card, autosave-badge, submit-state | T012 C |

A section receives `$sectionId` (use it as the `<section>` id) and `$sectionTitle`. Replace the
stub with your components in all their states; do not edit `gallery.blade.php`.
