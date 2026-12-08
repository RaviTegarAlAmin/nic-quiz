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

## Files

| File | What it is |
| --- | --- |
| `resources/views/components/layouts/student.blade.php` | Student layout: top tab bar (Dashboard, Ujian, Nilai, Kelas), profile menu, skip link, toast area; tabs collapse into a Menu button below `md` |
| `resources/views/ui/gallery.blade.php` | Gallery page; includes each section with `@includeIf`, so a missing section is skipped |
| `resources/views/ui/gallery/<part>.blade.php` | One section per part, owned by that part's task |
| `resources/css/tokens.css`, `tailwind.config.js` | B2 tokens (CSS variables and Tailwind theme values) |
| `tests/Feature/UiGalleryTest.php` | Render test that writes the HTML file |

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
