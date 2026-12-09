# Goals

Long-term direction. Milestones are the steps; each has a "done when" that can be checked.

## Goal: a new, consistent look for NIC-Quiz, chosen from mockups before any view is rebuilt

| Milestone | Done when | Status |
|---|---|---|
| m1-mockup-options | FigCraft file "Nic-Quiz New Mockup" has a Foundations page and three student-dashboard options; screenshots and notes are in `docs/mockups/`; the owner has picked a direction | done (owner picked B2 Tinta) |
| m2-ui-foundation | B2 Tinta tokens, self-hosted font, student layout and the full component set exist and the gallery screenshot matches the mockup; no existing page changed | done |
| d1-product-docs | audit, PRD, ERD (with erd.html), ARD and TRD are in `docs/product/`; the owner has read them and the roadmap is re-planned from them | approved |
| m3-student-pages | every page a student sees (login, dashboard, exam list, attempt, result, grades, classroom, profile) is built from the m2 components and rendered in tests at 1440 and 390; TRD R-17, R-18, R-42 (student, exam), R-44 checked. Waits for d1, s1 (e1 recommended) and the m3 spec corrected first: Pages row "Exam attempt", rules 1 and 6 (F-1, F-3, Q-7) | proposed |
| m4-frontend-structure | one layout per context, views grouped by role and feature, page scripts loaded per page instead of one bundle, unused views and duplicate components gone; TRD R-42 on every page; Tailwind 4, Vite 7 and Livewire 4 (if released and supported) in one step (ARD-7) | planned |
| m5-teacher-pages | teacher pages on the B2 components; TRD R-30 to R-32, R-44 checked; score change and release (g1) have pages | planned |
| m6-admin-pages | admin and homeroom pages on the B2 components; TRD R-36 to R-38, R-44 checked; promotion (R-35) and homeroom reset (R-4) have pages | planned |

## Goal: an exam app that is safe and correct (roadmap in `docs/product/TRD.md`, section 3)

Recommended order with the milestones above: o1, s1, e1, m3, g1, r1, m4, m5, m6.

| Milestone | Done when | Status |
|---|---|---|
| o1-deploy-safety | the app runs in Docker from one image (FrankenPHP app, queue worker and scheduler; MySQL 8 and Redis as containers; ARD-9) and today's database is moved into it; a push to `main` cannot deploy untested code or migrate without a backup; TRD R-40, R-41, R-45 to R-47 (R-46 restore: r1), R-50 to R-52 checked; `.agentic.json` records the deploy target | planned |
| s1-auth-and-access | each user reaches only their own role's pages and records, login is hardened, P16 is closed; TRD R-1 to R-5, R-8 to R-13, R-39 (factories), R-49 checked; `users.must_change_password` added in an additive migration; the tests of `docs/product/audit/auth.md` section 10 pass | planned |
| e1-exam-lifecycle | the server decides when an attempt opens, saves and closes; TRD R-7, R-14 to R-16, R-19, R-20, R-43 checked | planned |
| g1-scoring-queue | grading runs as a queued job and students see results only when released; TRD R-22 to R-29, R-48 checked; one additive migration adds `exam_assignments.results_released_at`, `embeddings.model`, `questions.ref_answer_embed_model` and UQ `embeddings.answer_id` | planned |
| r1-roles-and-schema | one `users` table with a role, no delete removes results; TRD R-6, R-21, R-33 to R-35, R-39 (seeders), R-46 (restore before step 4) checked, following `docs/product/ERD.md` section 4 in the order step 0, then 5, then 1 to 4 | planned |
