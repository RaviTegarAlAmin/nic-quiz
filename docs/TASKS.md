# Tasks

The queue. Format and rules: `.agentic/core/workflow.md` section 3.

`- [ ] T001 | fix|feat|enhance|chore | boilerplate|hard | Title | done when: <check> | after: T000`

States: `[ ]` todo, `[~]` doing, `[x]` done, `[!]` blocked. Only the owner sets a milestone to
`status: approved`. Nothing under "Proposed" is ever run.

## Milestone: m1-mockup-options | status: done
Spec: `docs/specs/m1-mockup-options.md`

- [x] T001 | chore | hard | mockup: Foundations page in FigCraft (review settings, Theme and Scale variables, six components) | done when: page Foundations exists, design.audit on it has no high finding, docs/mockups/foundations.png and docs/mockups/README.md are committed
- [x] T002 | feat | hard | mockup: Option A - Tenang, single-page HTML (dashboard + component sheet) | done when: docs/mockups/option-a-tenang.html and .png are committed, html-shot at 1440 reports no overflow or load warning, README has its entry | after: T001
- [x] T003 | feat | hard | mockup: Option B - Arena, single-page HTML (dashboard + component sheet) | done when: docs/mockups/option-b-arena.html and .png are committed, html-shot at 1440 reports no overflow or load warning, README has its entry | after: T001
- [x] T004 | feat | hard | mockup: Option C - Rapor, single-page HTML (dashboard + component sheet) | done when: docs/mockups/option-c-rapor.html and .png are committed, html-shot at 1440 reports no overflow or load warning, README has its entry | after: T001
- [x] T005 | feat | hard | mockup: round 2, Option B1 - Kertas, single-page HTML (student dashboard, exam page, admin Data Siswa, components) | done when: docs/mockups/option-b1-kertas.html and .png are committed, html-shot at 1440 reports no overflow or load warning, README has its entry
- [x] T006 | feat | hard | mockup: round 2, Option B2 - Tinta, single-page HTML (student dashboard, exam page, admin Data Siswa, components) | done when: docs/mockups/option-b2-tinta.html and .png are committed, html-shot at 1440 reports no overflow or load warning, README has its entry
- [x] T007 | feat | hard | mockup: round 2, Option B3 - Lembut, single-page HTML (student dashboard, exam page, admin Data Siswa, components) | done when: docs/mockups/option-b3-lembut.html and .png are committed, html-shot at 1440 reports no overflow or load warning, README has its entry

## Proposed

### After m1-mockup-options (proposed 2026-12-08)
Owner picked Arena on 2026-12-08: P1 to P5 concern options A and C and are dropped unless he returns to them.
Recommended order: P1, P2, P3, P4, P5, P6, P7, P8
- P1 | fix | boilerplate | Option C: Escape closes the account menu only when it is open | why: option-c-rapor.html:747 steals focus from the search box; B does it right at option-b-arena.html:780
- P2 | fix | boilerplate | Option C: exam card "Mulai" matches its state | why: option-c-rapor.html:614-621 shows "Belum mulai" with an enabled primary button
- P3 | fix | boilerplate | Contrast fixes in A and C | why: option-a-tenang.html:53,65 muted on sidebar is about 4.45:1; option-c-rapor.html:175 tab count is about 4.3:1
- P4 | fix | boilerplate | Option C rail label fallback (shorter label or overflow-wrap) | why: option-c-rapor.html:61-64 "Dashboard" overflows without Plex Condensed
- P5 | enhance | boilerplate | Option A: use the student grade table like B and C | why: option-a-tenang.html:488-514 is a teacher table, so the sheets do not compare like with like
- P6 | fix | boilerplate | README: restructure the FigCraft section, remove stale sentences | why: docs/mockups/README.md:81-83,103-104,141-142
- P7 | fix | boilerplate | DECISIONS.md: log the HTML-route decision, mark the FigCraft lines superseded | why: docs/DECISIONS.md:5-8
- P8 | feat | hard | m2-ui-baseline: build the chosen direction into the UI baseline | why: next unfinished goal in GOALS.md; needs the owner's pick first (host fonts locally via Vite)

### After m1-mockup-options round 2 (proposed 2026-12-08)
Recommended order: P9, P10, P11 (P1 to P8 above stay as listed; P1 to P5 only if the owner returns to A or C)
- P9 | fix | boilerplate | B2 Tinta: essay question 27 counts as answered | why: option-b2-tinta.html:954 and handler at 1018-1021 never mark 27 answered; B1 (1077) and B3 (1104) do
- P10 | fix | boilerplate | B1 and B2: grid numbers 26 to 28 scroll to the essay card, not the multiple-choice card | why: option-b1-kertas.html:1026, option-b2-tinta.html:990; B3 does it right at option-b3-lembut.html:1087
- P11 | fix | boilerplate | B3 Lembut: apply the nits listed in STATUS (timer digit colour, "elapsed" wording, essay no. 26 to 28, Komponen card spacing) | why: only needed if Lembut is chosen

