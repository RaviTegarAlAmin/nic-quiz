# Mockups: m1-mockup-options

Design directions for the new NIC-Quiz look. Spec: `docs/specs/m1-mockup-options.md`.

The three options are single-page HTML files (owner's decision, 2026-12-08). The FigCraft
sections further down (Foundations, variables, components) are reference only; the HTML options
choose their own palette and type.

## Options

### A - Tenang (`option-a-tenang.html`, screenshot `option-a-tenang.png`)

- **What:** the student dashboard ("Dashboard Siswa") with its left sidebar, then the component
  sheet ("Komponen": navigation states, data table, dashboard cards, buttons and tags, form input,
  empty state).
- **Idea:** a calm study desk. Warm paper, indigo ink and thin rules; the page opens with one
  quiet serif sentence about the exam that is running now and a single "Lanjutkan ujian" action.
- **How it differs:** left sidebar, few boxes (sections are divided by hairlines, not cards),
  editorial serif headings and large serif numerals, generous whitespace; subject averages are a
  quiet serif number list on hairlines, with the ones below KKM 75 in ochre (no charts). The
  grown-up version of today's cream-and-indigo app.
- **Fonts:** Newsreader (headings, numerals) and Hanken Grotesk (UI text), one Google Fonts
  stylesheet; fallbacks Georgia and the system sans.
- **Palette:** paper `#F5F0E1`, sidebar `#ECE5D0`, sheet `#FBF8EF`, ink `#1D1B33`, indigo
  `#2F2A78`, rules `#D8CFB6`; status sage `#3E6B50`, ochre `#8A5A12`, brick `#9C3B2E`. Any
  score below KKM 75 is ochre; brick is only for a named danger state (e.g. "Waktu habis").
- **Open:** open `docs/mockups/option-a-tenang.html` in a browser (works offline, then with
  fallback fonts). Hover and Tab show states; the tabs above the table filter its rows.

### B - Arena (`option-b-arena.html`, screenshot `option-b-arena.png`)

- **What:** the student dashboard ("Dashboard Siswa") under a top navigation bar, then the
  component sheet ("Komponen": navigation states and profile menu, the "Nilai Saya" data table,
  dashboard cards, buttons, tags and score badges, form input, empty state).
- **Idea:** quiz-game energy. The exam that is open now is the hero: a big cobalt block with the
  exam title, its chips (course code, duration, question mix, teacher), a ticking "Ditutup dalam"
  countdown in large numerals and one "Mulai Ujian" button. Everything else sits around it.
- **How it differs:** top navigation (no sidebar), with a "12 ujian tepat waktu" streak chip and
  the profile menu on the right; chunky blocks with 3px ink outlines and hard offset shadows;
  stat tiles as solid colour blocks (yellow upcoming, tomato active, green finished) with big
  numerals; average score as a progress ring plus thick subject bars with a dotted KKM 75 line;
  latest scores as colour-banded score cards. Buttons lift on hover and press into their shadow.
- **Fonts:** Lilita One (headings, numerals, course codes) and Rubik (UI text, tabular numerals),
  one Google Fonts stylesheet; fallbacks Arial Rounded MT Bold / Trebuchet MS and the system sans.
- **Palette:** ground `#E8F0FB`, ink `#1D2340` (outlines, text, the Komponen band), cobalt
  `#2D5BFF` (hero, white text), sun `#FFCB2B` (primary action, active nav), grass `#2ECC71`,
  tomato `#FF5B3A`, mist `#D5DCE8` (disabled); light tints of each for rows and tags. Score bands:
  75 and up grass ("Lulus"), 60 to 74 sun ("Remedial"), below 60 tomato ("Tidak Lulus"), ungraded
  grey ("Menunggu"). Ink text on sun, grass and tomato; white only on cobalt.
- **Open:** open `docs/mockups/option-b-arena.html` in a browser (works offline, then with
  fallback fonts). The profile button opens its menu; the tabs on "Ujian Aktif" filter the list;
  the table's search box and status chips filter its rows; Tab shows focus rings.

### C - Rapor (`option-c-rapor.html`, screenshot `option-c-rapor.png`)

- **What:** the student dashboard ("Dashboard Siswa") beside a slim icon rail, then the component
  sheet ("Komponen": navigation and account states, the "Nilai saya" data table, dashboard cards,
  buttons and tags, form input, empty state), each group as a labelled row of a spec sheet.
- **Idea:** a precise academic report. The page reads like a printed report card: an identity
  strip (Nama, NIS, Kelas, Semester, Wali kelas) under the title, a hairline strip of five exam
  statistics, and subject averages as a report table with score bars, a KKM 75 tick, a
  sparkline of the graded exam scores and a predikat (A to D) per subject.
- **How it differs:** slim 64 px icon rail with short labels (no sidebar text, no top nav); two
  dense columns (report table left, "Ujian aktif" with Berlangsung / Akan datang tabs and
  "Aktivitas terakhir" right); hairline cells and tables instead of cards or colour blocks; small
  type, tabular numerals and data marks (bars, sparklines) carry the hierarchy, not big numerals or
  serif headings; one accent only.
- **Fonts:** IBM Plex Sans (UI text, figures, tabular numerals) and IBM Plex Sans Condensed
  (labels, column heads, codes, metadata), one Google Fonts stylesheet; fallbacks Segoe UI /
  Helvetica Neue / Arial and Arial Narrow.
- **Palette:** paper `#EEEEEA`, sheet `#FFFFFF`, wash `#F6F6F3`, ink `#17191C`, muted `#5E646B`,
  hairlines `#D3D4CE` / `#A9ABA4`; the one accent is petrol `#0D5C63` (active nav, primary action,
  passing bars, predikat A). Status only: green `#2E6A3C` ("Lulus"), amber `#875C00` (below KKM,
  "Remedial", "Ditunda"), red `#A1352A` (below 60 "Tidak lulus", running timer, "Keluar"), grey
  ("Menunggu"), each with a light wash for tags.
- **Open:** open `docs/mockups/option-c-rapor.html` in a browser (works offline, then with
  fallback fonts). The account button at the bottom of the rail opens its menu (Esc closes it); the
  tabs on "Ujian aktif" switch lists; in "Nilai saya" the search box and the "Filter status" chips
  filter the rows; Tab shows focus rings.

## Round 2: options based on Arena

The owner picked B - Arena and asked for less colour, so the same look can also serve the admin
app. Each round-2 file has four sections with jump links at the top: Dashboard Siswa, Halaman
ujian, Admin: Data Siswa, Komponen. Spec: "Round 2" in `docs/specs/m1-mockup-options.md`.

### B1 - Kertas (`option-b1-kertas.html`, screenshot `option-b1-kertas.png`)

- **What:** the student dashboard under a top navigation bar; the exam page (timer, 28-question
  grid with answered / unanswered / current / flagged and a legend, a multiple-choice question
  with B selected, an essay question while it saves, Hapus pilihan / Kembali / Lanjut, Selesai &
  Kirim, autosave status); the admin "Data Siswa" screen (sidebar, statistics row, student table
  for XI IPA 2 with search, class filter, Impor Excel / Ekspor, three rows selected with the bulk
  action bar, status tags, row actions, pagination, and the "Tambah Siswa" panel open with an NIS
  error); and a compact component sheet.
- **Idea:** the option closest to the references: a printed worksheet. Cream paper with a dot
  grid, pure black 2-3 px lines, square corners and a hard black shadow without blur. Arena's
  structure stays (the open exam as the hero, big numerals, clear status) but the candy blocks
  are gone: everything is black, white and paper, with lime only where something is selected,
  answered or the key number, and blue only on the action you are meant to take.
- **How it differs:** of the three round-2 options, the most raw and most retro. Labels are
  small uppercase monospace; headings are heavy, slightly expanded grotesk; the countdown and the
  exam timer are lime digits on a black block. Subject averages are black bars with a dashed KKM
  75 line, hatched when below KKM (no colour needed). In the admin screen the same lines and
  shadows carry a dense table; selected rows get a pale lime tint, and the bulk action bar is a
  black strip.
- **Fonts:** Archivo (headings at 900 weight and partly expanded width, UI text, big numerals)
  and JetBrains Mono (labels, codes, NIS, timers), one Google Fonts stylesheet; fallbacks
  Helvetica Neue / Arial and ui-monospace / Menlo / Consolas.
- **Palette:** paper `#F1EDE2` with dots `#C9C1AA`, sheet `#FFFFFF`, panel heads `#E9E4D6`, ink
  `#000000`, muted text `#4A4740`; highlight lime `#D6F04A` (pale `#F1FAC4` for selected rows);
  action blue `#2433D6` (pressed `#1A26A6`). Status only, as text on a light tint: green `#17663A`
  ("Lulus", "Aktif", "Tersimpan"), amber `#7A4E00` ("Remedial", "Belum login", "Ditunda", "Menyimpan",
  scores 60 to 74), red `#9B2414` ("Tidak lulus", errors, Hapus, scores below 60), grey `#5C5A53`
  ("Menunggu", "Nonaktif").
- **Open:** open `docs/mockups/option-b1-kertas.html` in a browser (works offline, then with
  fallback fonts). The countdowns tick. The profile button opens its menu, and the "Ujian aktif"
  tabs filter the list. On the exam page, clicking an option, Hapus pilihan, Tandai soal or a
  question number updates the grid, the legend and the autosave badge, and typing in the essay
  shows "Menyimpan..." then "Tersimpan". In the admin table, row checkboxes and "select all" drive
  the bulk bar, the search box filters rows, and Tambah Siswa / the close button open and close
  the panel. Tab shows focus rings.

### B2 - Tinta (`option-b2-tinta.html`, screenshot `option-b2-tinta.png`)

- **What:** the student dashboard inside an app window with a top tab bar; the exam page (a
  "Sisa waktu" timer, a 28-question "Daftar Soal" grid with answered / unanswered / current /
  flagged and a legend with counts, a multiple-choice question with B selected, an essay question
  (no. 27) while it saves, Hapus pilihan / Kembali / Lanjut, Selesai & Kirim with its confirmation,
  autosave status); the admin "Data Siswa" screen (sidebar, statistics row, student table for
  XI IPA 2 with search, class and status filters, Impor Excel / Ekspor / Tambah Siswa, three rows
  selected with the bulk action bar, status tags, edit and delete row actions, pagination, and the
  "Tambah Siswa" side panel open with the app's own "Alamat terlalu pendek" error); and a compact
  component sheet laid out as one ruled grid.
- **Idea:** the sober, admin-first option: brutalist structure with the volume turned down. Ink-navy
  lines of 1.5 to 2 px, 6 px corners, a short 3 px offset shadow only on the outer frames and main
  actions, and the app's own indigo as the one colour that means "act here" or "this is chosen".
  Selection is always a pale indigo tint (selected option, answered questions, selected rows,
  active menu item), never a new colour.
- **How it differs:** the calmest and densest of the three round-2 options. No dot grid, no lime,
  no monospace: labels are small sentence-case condensed text, and hierarchy comes from width and
  weight of one family. Facts are set in ruled cells (the hero's Mata pelajaran / Durasi / Soal /
  Guru strip, a four-cell statistics strip with big condensed tabular numerals) rather than
  blocks. The countdown is navy digits in outlined cells on an indigo tint; the exam timer is
  plain big numerals over a thin elapsed-time bar. Subject averages are indigo bars with a solid
  KKM 75 tick; below KKM the bar is amber-hatched and the score amber. In the admin screen the
  bulk bar is an indigo-tint strip, and the Tambah Siswa form is a side panel, not a modal, so the
  table stays visible.
- **Fonts:** Instrument Sans (variable width 75 to 100 and weight 400 to 700: condensed 700 for
  headings and big numerals, normal width for UI text, tabular numerals everywhere), one Google
  Fonts stylesheet; fallback Segoe UI / system sans.
- **Palette:** ground `#ECEEF2`, sheet `#FFFFFF`, panel heads `#F5F6F9`, ink-navy `#1A2238`
  (lines, text, shadow, current question), muted text `#4A5168`, inner rules `#CDD2DC`; the one
  accent and action colour is indigo `#6546E0` (white text 6:1; pressed `#5233C9`, text on tint
  `#4B2FC0`), tints `#F0ECFD` and `#DED5FB` for selection. Status only, as text on a light tint:
  green `#1E6B45` ("Lulus", "Aktif", "Tersimpan"), amber `#8A5300` ("Remedial", "Belum login",
  "Menyimpan", flagged questions, scores below KKM 75), red `#B0322A` ("Tidak lulus", errors,
  Hapus, scores below 60), grey `#555C70` ("Menunggu", "Nonaktif").
- **Open:** open `docs/mockups/option-b2-tinta.html` in a browser (works offline, then with the
  fallback font). The jump bar at the top links to the four sections. The countdowns tick, and the
  "Ujian Aktif" tabs filter the list. On the exam page, clicking an option, Hapus pilihan, Tandai
  soal, Kembali / Lanjut or a question number updates the grid, the legend, the progress line and
  the autosave badge; typing in the essay shows "Menyimpan..." then "Tersimpan"; Selesai & Kirim
  asks "Akhiri ujian sekarang?". In the admin table, row checkboxes and "select all" drive the bulk
  bar, the search box filters by name or NIS, the class filter changes the heading, and Tambah
  Siswa / the close button (or Esc) open and close the panel. Tab shows focus rings.

### B3 - Lembut (`option-b3-lembut.html`, screenshot `option-b3-lembut.png`)

- **What:** the student dashboard under a rounded top navigation bar; the exam page (a "Sisa
  waktu" timer with an elapsed bar, a 28-question "Daftar Soal" grid with answered / unanswered /
  current / flagged and a legend with counts, a multiple-choice question with B selected, an essay
  question (no. 27) while it saves, Hapus pilihan / Kembali / Lanjut, Selesai & Kirim with the app's
  "Akhiri Ujian Sekarang?" confirmation, autosave status); the admin "Data Siswa" screen (sidebar,
  statistics row from the app's class info: Total Siswa, Total Murid, Laki-Laki, Perempuan; a row of
  class chips as the class filter, Upload Excel / Download / Tambah Siswa, the "Tambahkan Siswa"
  form open inline above the table with the app's own "Tanggal lahir tidak sesuai" error, the
  student table with the app's columns Nama / Gender / NIS / Alamat plus Status, three rows selected
  with the bulk action bar, search, edit and delete row actions, pagination); and a compact
  component sheet of six cards.
- **Idea:** the round-2 option that keeps most of Arena's character, made friendly rather than
  loud. Chunky rounded shapes (14 to 16 px, 22 to 26 px on the big frames), Arena's Lilita One
  numerals, navy outlines and a hard navy shadow on a soft blue-grey ground. Warm yellow is the one
  accent: the only colour block is the student hero (a yellow block with white countdown tiles and
  a navy "Mulai Ujian" button); everywhere else yellow marks what is chosen or the main action
  (active nav, selected option, answered questions, checked rows, the primary button).
- **How it differs:** of the three round-2 options, the softest and most "student" one. No dot
  grid, no monospace, no square corners (B1), and no indigo tint system or condensed type (B2):
  surfaces are white, selection is yellow, and hierarchy comes from Lilita One display numbers
  against plain Figtree text. Statistic tiles are white with big numerals (Arena's coloured tiles are
  gone). Subject averages are navy bars with a yellow KKM 75 line; below KKM the bar is amber-hatched
  and the score amber. In the admin screen the shadow stays on the outer frame and buttons only,
  inner lines are 2 px, the table head is pale grey (not yellow), selected rows are pale yellow and
  the bulk action bar is a navy strip. The add form opens inline above the table instead of as a
  modal or side panel, and classes are picked from chips, like the app's classroom cards.
- **Fonts:** Lilita One (headings, numerals, course codes, timers) and Figtree (UI text, tabular
  numerals; the app's own UI font), one Google Fonts stylesheet; fallbacks Arial Rounded MT Bold /
  Trebuchet MS and Segoe UI / system sans.
- **Palette:** ground `#E3E8F0`, panel heads and soft fills `#EEF2F7`, sheet `#FFFFFF`, navy
  `#1D2340` (lines, text, shadow, current question, bulk bar), muted text `#4A5170`, inner rules
  `#CBD3E1`; the one accent is warm yellow `#FFC93C` (hover `#F2B312`, tints `#FFF1C7` and
  `#FFF8E3` for selected rows and the live exam), always with navy text. Status only, as text on a
  light tint: green `#1D6E45` ("Lulus", "Aktif", "Tersimpan"), amber `#8A4B00` ("Remedial", "Belum
  login", "Menyimpan", flagged questions, scores below KKM 75), red `#B02A20` ("Tidak Lulus",
  errors, Hapus, scores below 60), grey `#4F5873` ("Menunggu", "Nonaktif").
- **Open:** open `docs/mockups/option-b3-lembut.html` in a browser (works offline, then with
  fallback fonts). The jump bar at the top links to the four sections. The countdowns tick. The
  profile button opens its menu (Esc closes it), and the "Ujian Aktif" tabs filter the list. On the
  exam page, clicking an option, Hapus pilihan, Tandai soal, Kembali / Lanjut or a question number
  updates the grid, the legend, the answered count and the autosave badge; typing in the essay shows
  "Menyimpan..." then "Tersimpan"; Selesai & Kirim asks "Akhiri Ujian Sekarang?". In the admin
  screen, row checkboxes and "select all" drive the bulk bar, the search box filters by name or NIS,
  the class chips change the heading and the statistics, and Tambah Siswa / the close button (or
  Esc) open and close the form. Tab shows focus rings.

## FigCraft foundations (reference only)

## Where

- Tool: FigCraft on the owner's PC, window mode (`.agentic/scripts/figcraft.py`).
- File: **Nic-Quiz New Mockup** (open in the FigCraft window, not saved to a path yet).
- Font: **Inter** (Regular, SemiBold, Bold). Figtree, the app's font, is not installed in
  FigCraft (`text.fonts {"family":"Figtree"}` returns nothing), so the spec's fallback is used.

| Page | Main frame (layer id) | Screenshot |
|------|-----------------------|------------|
| Foundations | `Foundations` (2), 1440 wide | `foundations.png` |

## Review settings (`design.configure`)

Preset `recommended`, grid 4, radii 8 / 12 / 999 (pill), brand colours from `tailwind.config.js`:
`#F4F1DE` (cream), `#6546E0` (indigo), `#81B29A` (sage), `#F2CC8F` (sand), `#E07A5F` (terracotta).

## Variables

### `Theme` (modes `A`, `B`, `C`)

Mode A is the app's current palette. B and C are copies of A for now; the option tasks set
their own values. The source shade in `tailwind.config.js` is in brackets.

| Variable | A |
|----------|---|
| `bg/page` | `#F4F1DE` (primary-500, cream) |
| `bg/surface` | `#FFFFFC` (primary-100) |
| `bg/subtle` | `#F7F6E9` (primary-400) |
| `text/primary` | `#1F2937` (Tailwind gray-800) |
| `text/muted` | `#4B5563` (Tailwind gray-600, used by the dashboard views) |
| `text/on-accent` | `#FFFFFC` (primary-100) |
| `border/default` | `#DBD4B4` (primary-600, sand) |
| `accent/default` | `#6546E0` (secondary-400, indigo) |
| `accent/subtle` | `#EDE1FA` (secondary-100) |
| `status/success` | `#488563` (success-700, sage) |
| `status/warning` | `#B58650` (warning-700, sand) |
| `status/danger` | `#C9664D` (danger-600, terracotta) |

### `Scale` (one mode, `Default`)

`space/4`, `space/8`, `space/12`, `space/16`, `space/24`, `space/32`, `radius/8`, `radius/12`,
`radius/pill` (999). Gaps, paddings and corner radii of the components and the page frame are
bound to these.

## Components (on the Foundations page)

All built with auto layout; fills, strokes and text colours bound to `Theme` variables.
Icons are simple shape placeholders (no icon library).

| Component | Layer id | Variants | Text properties |
|-----------|----------|----------|-----------------|
| `Button` (set) | 111 | `Variant=Primary` (54), `Variant=Outline` (56) | `Label` |
| `Input` | 62 | - | `Placeholder` |
| `Card` | 69 | - | `Title`, `Body` |
| `Nav item` (set) | 112 | `State=Default` (78), `State=Active` (81) | `Label` |
| `Tag` (set) | 113 | `Status=Success` (89), `Warning` (92), `Danger` (95), `Neutral` (98) | `Label` |
| `Stat` | 105 | - (frame `Icon slot` 106 holds the icon placeholder) | `Label`, `Value` |

Option pages place **instances** of these and set their main frame to their `Theme` mode
(`variable.setMode {ids, collection: "Theme", mode: "A"|"B"|"C"}`).
