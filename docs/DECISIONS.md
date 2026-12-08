# Decisions

One line per decision, newest first: `YYYY-MM-DD | decision | why`

2026-12-08 | Round 2 of mockups: three toned-down options in the Arena family (B1 Kertas, B2 Tinta, B3 Lembut), each with student dashboard, exam page, admin Data Siswa and components | the owner picked Arena and wants it usable for the admin application; two reference screenshots given
2026-12-08 | Owner picked Option B - Arena as the base direction | he prefers its energy and structure over Tenang and Rapor
2026-12-08 | Mockup options are single-page HTML files, not FigCraft pages | they can be built with the PC off; FigCraft foundations stay as reference
2026-12-08 | Foundations use Inter, text greys are Tailwind gray-800/600, status colours use darker shades (success-700, warning-700, danger-600) | Figtree not installed in FigCraft; the app palette has no text greys; contrast
2026-12-08 | Mockup tasks are verified by FigCraft's design.audit (no high finding) plus a saved screenshot, not by running code | a mockup has no code path to run
2026-12-08 | Kickoff is provisional: stack recorded, tests and deploy target not decided; the CLAUDE.md rule that agents do not run tests, builds or migrations stays in force | the first milestone is design only; the code questions wait for the first code milestone
2026-12-08 | First milestone is m1-mockup-options: minimal foundations and three student-dashboard directions in FigCraft file "Nic-Quiz New Mockup" | the owner wants several options to choose from before any view is rebuilt
2026-12-08 | Agentic toolkit 0.1.0-dev added (see AGENTS.md) | trial of agentic-coding-master on this repo
