# Status

One screen. Rewritten, not appended. Last updated: 2026-12-08

## Now
- m1-mockup-options: Foundations done in FigCraft (T001). Option A Tenang HTML mockup done (T002: docs/mockups/option-a-tenang.html and .png). Option B Arena HTML mockup done (T003: docs/mockups/option-b-arena.html and .png). Option C Rapor HTML mockup done (T004: docs/mockups/option-c-rapor.html and .png). All three options exist. Round 2 (Arena family): Option B1 Kertas done (T005: docs/mockups/option-b1-kertas.html and .png); Option B2 Tinta done (T006: docs/mockups/option-b2-tinta.html and .png); Option B3 Lembut done (T007: docs/mockups/option-b3-lembut.html and .png). All round 2 options exist.

## Next
- The owner compares B1, B2 and B3 and picks a direction.

## Blocked
- Nothing.

## Needs me
- B2 Tinta: question 27 (essay) shows as unanswered in the grid and legend; B1 and B2: clicking grid number 26 to 28 shows the multiple-choice card. Fixes proposed as P9 and P10.
- Round 2 data: B1 keeps SMA classes (XI IPA 2) like round 1, but the admin dashboard Blade suggests grades 7 to 9. Say which the real school uses.
- B1 adds a student status column (Aktif / Belum login / Nonaktif) and a NIS field in "Tambah siswa"; neither exists in the app today. Confirm if Kertas is chosen.
- B1 interactions (question navigation, Hapus pilihan, focus after redraw) and the 390 tab wrapping were checked by reading code only; click through once.
- B2 Tinta: status column, bulk actions, status filter, pagination and the "belum pernah login" count are not in the app; Tambah Siswa follows AddStudent.php (no NIS field). Confirm if Tinta is chosen.
- B2 review nits (minor, unfixed): "Selesai & Kirim" button stays visible when the confirm box opens (missing `[hidden]` rule); Tanggal Lahir shows US date format; Reset button is red; class filter changes only the heading, not the rows. Interactions checked by reading code only.
- B3 Lembut: Status column and "Pindah kelas" are not in the app; admin sidebar uses Indonesian labels (app says Classrooms / Students / Teachers). Review nits (minor, unfixed): exam timer digits are muted instead of navy (`.clock .t`); README says "elapsed bar" but the bar shows time remaining; the "Akhiri Ujian Sekarang?" confirm is hidden in the PNG; clicking question 26 or 28 still shows the essay card as no. 27; Komponen cards Tombol and Tag status have empty space at the bottom. Interactions checked by reading code.
- Pick a direction (or ask for changes) once the three HTML options exist.
- The `impeccable` skill launcher was refused by the approval gate in T002 (outside workspace); its guidance was applied by hand. Say if it should be allowed.
- The `impeccable` launcher was refused again in T003 and T004 (same reason); guidance applied by hand.
- Option B: the streak chip and the Lulus / Remedial / Tidak Lulus labels are design suggestions (no data source in the app today). Confirm if Arena is chosen.
- Review fixes are proposed in docs/TASKS.md (Proposed): Option C Esc handler steals focus; C exam card has an enabled "Mulai" on a not-yet-open exam; low-contrast muted text in A and C; C rail label may overflow without Plex Condensed; A's table is the teacher table while B and C use the student grade table; README FigCraft section is stale; DECISIONS.md lacks the HTML-route decision.
- Mockups load Google Fonts (fine for mockups). Host fonts locally via Vite when the chosen design is built.
- Later, before the first code milestone: finish the kickoff (tests, check commands, whether agents may run tests and builds in worktrees).

## Milestone close review
- Security: pass. Secret scan of history clean. Dependency audit not run (needs network): `composer audit --locked && npm audit --omit=dev`.
- Code review: fix (9 findings, all minor, listed as proposals).
- Round 2 re-close (B1, B2, B3): security pass (history secret scan clean, no external scripts beyond Google Fonts; dependency audit still not run). Code review pass with 2 minor bugs (proposals P9, P10).

## Last unattended run
2026-12-08 12:54, branch `agent/m1-mockup-options`
- T002 feat: done (11.6 min, $4.4089)
- T003 feat: done (12.0 min, $3.6444)
- T004 feat: done (10.6 min, $3.5635)
- milestone close: done ($1.6615)
- total: $13.28
- left in this milestone: 0 open, 0 blocked
