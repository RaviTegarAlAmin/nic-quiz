# m2-ui-foundation: B2 Tinta as the app's design system

## Goal
Turn the chosen mockup, `docs/mockups/option-b2-tinta.html` (owner's pick, 2026-12-08), into the
real design system: tokens, a self-hosted font, one student layout, and a full set of Blade
components, shown together on a gallery page that is compared with the mockup. No existing page
changes its look in this milestone; that is m3 (student pages).

## Users
Students first (m3 rebuilds their pages on these components). Teacher and admin pages keep
working and keep their current look until their own milestones.

## Behaviour
1. **Tokens.** The B2 values (the `:root` block of the mockup: ground, sheet, head, ink, ink-2,
   rule, rule-soft, indigo with press and text shades, tint, tint-2, ok / warn / bad / none with
   their backgrounds, 2px and 1.5px ink lines, 6px radius, 3px offset shadow) exist as Tailwind
   theme values and as CSS variables. They are **added**: the old `primary`, `secondary`,
   `danger`, `warning`, `success` palettes and the Figtree font stay, so untouched pages render
   as before.
2. **Font.** Instrument Sans (variable weight 400 to 700 and width 75 to 100) is served by the
   app itself through Vite. No request to Google Fonts or any other host. Tabular numerals on
   numbers.
3. **Components** are anonymous Blade components under `resources/views/components/ui/`, one
   file each, configured by props and slots, no inline colours or one-off sizes. A PHP class
   only where there is real logic. Each has the states the mockup shows (hover, focus ring,
   disabled, error, selected, empty, loading where it applies) and works with Livewire
   (`wire:model`, `wire:click`, `wire:loading`) and Alpine through the attribute bag.
4. **Gallery.** `resources/views/ui/gallery.blade.php` shows every component in every state with
   the app's own Indonesian content. It is not linked from any menu and not reachable in
   production. A render test writes it to an HTML file; `html-shot` turns that into
   `docs/ui/gallery.png` at 1440 and checks 390 for overflow.
5. **Student layout.** `components/layouts/student.blade.php`: the B2 top tab bar (Dashboard,
   Ujian, Nilai, Kelas), profile menu, skip link, toast area. Mobile: the tabs collapse into a
   menu. `layout/main.blade.php` is not changed.
6. **Exam behaviour the mockup gets wrong, to build right:** an essay answer counts as answered
   in the question grid once it has text; a grid number scrolls to its own question card,
   whatever its type.
7. **Accessibility.** Text contrast at least 4.5:1, visible focus on everything focusable,
   labels tied to inputs, dialogs and the side panel trap focus and close on Escape, status never
   by colour alone.
8. **Name clashes.** If a new component name is taken by an old component that teacher or admin
   views still use (`ui/toast`, `ui/detail-card`), the old file is renamed `<name>-legacy`, its
   usages updated, and this is listed under DEVIATIONS.

## Target structure (new files go here from the start; old files move in m3 and m4)
```
resources/views/components/ui/        design-system primitives (this milestone)
resources/views/components/layouts/   student (this milestone); exam, auth, app later
resources/views/components/student/   student domain components (m3)
resources/views/livewire/<role>/<feature>/
resources/views/ui/gallery.blade.php
resources/css/app.css  tokens.css
resources/js/app.js                   core only; page scripts move to resources/js/pages/ in m4
docs/ui/                              gallery screenshot and README (how to render, component list)
```

## Checks (worktree only; decided 2026-12-08, see docs/DECISIONS.md)
`composer install`, `npm ci`, `npm run build`, `php artisan view:cache`, and `php artisan test`
on in-memory SQLite. No `.env` file is created or read: test settings live in `phpunit.xml`.
Nothing listens on a port. Never against a real database.

## Out of scope
Rebuilding any existing page; teacher and admin layouts; dark mode; removing old components or
palettes; splitting the JS bundle (m4); controller or Livewire logic.

## Parts for parallel tasks
### T011 parts
- A: `components/ui/` button, link-button, icon-button, icon - actions and the icon wrapper (Lucide)
- B: `components/ui/` field, input, textarea, select, checkbox, radio - form controls with help and error text
- C: `components/ui/` card (with head), tag, score-badge, stat, progress (KKM tick), avatar, empty-state, skeleton - display

### T012 parts
- A: `components/ui/` tabs, table, pagination, alert - structure
- B: `components/ui/` modal, confirm, side-panel, dropdown, toast - overlays (Alpine)
- C: `components/ui/exam/` timer, countdown, question-grid (with legend), option, question-card, autosave-badge, submit-state - exam

Each part also writes its own gallery section in `resources/views/ui/gallery/<part>.blade.php`
(T010 creates the gallery page that includes them), so parts never edit the same file.

## Open questions
- School level in sample content: the mockup uses SMA classes (XI IPA 2), the admin dashboard
  code suggests grades 7 to 9. The gallery uses whatever the seeders use.
