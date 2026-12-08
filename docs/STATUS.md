# Status

One screen. Rewritten, not appended. Last updated: 2026-12-08

## Now
- m1-mockup-options: Foundations done in FigCraft (T001). Option A Tenang HTML mockup done (T002: docs/mockups/option-a-tenang.html and .png). Option B Arena HTML mockup done (T003: docs/mockups/option-b-arena.html and .png). Option C Rapor HTML mockup done (T004: docs/mockups/option-c-rapor.html and .png). All three options exist.

## Next
- Owner pulls the branch, opens docs/mockups/*.html and picks a direction.

## Blocked
- Nothing.

## Needs me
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

## Last unattended run
2026-12-08 12:54, branch `agent/m1-mockup-options`
- T002 feat: done (11.6 min, $4.4089)
- T003 feat: done (12.0 min, $3.6444)
- T004 feat: done (10.6 min, $3.5635)
- milestone close: done ($1.6615)
- total: $13.28
- left in this milestone: 0 open, 0 blocked
