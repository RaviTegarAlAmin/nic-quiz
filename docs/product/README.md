# NIC-Quiz product documents

What the app does today, what is wrong with it, what it should become, and in which order.

## Reading order

1. `PRD.md`: who uses the app and what each role can do today (works, defects, missing).
2. `audit/auth.md`, `audit/data.md`, `audit/backend.md`, `audit/frontend.md`: the evidence,
   finding by finding, with `file:line` and severity. Read when a PRD row cites an id.
3. `ERD.md` (and `erd.html`, opened from the file system): tables today, the target with one
   `users` table, and the migration steps.
4. `ARD.md`: nine architecture decisions, proposed except the parts the owner accepted on 2026-12-09 (ARD-4, ARD-7, ARD-9).
5. `TRD.md`: requirements R-1 to R-52, each with its source and its check, and the roadmap.

## Summary

1. NIC-Quiz runs exams for one SMP (grades 7 to 9): students, teachers and admins.
2. The audits list 139 findings: auth 35, data 16, backend 55, frontend 33.
3. Worst today: students can open other students' attempts; teachers can change any exam.
4. Admin Livewire actions have no admin check of their own (P16).
5. The server enforces neither the exam window nor the time limit.
6. Deletes cascade into graded results; NIS and NIP are not unique.
7. Essay grading blocks the teacher's page and scores a blank essay at half points.
8. Recommended target: one `users` table with a role, one action per use case, grading on a queue.
9. Recommended order: o1 deploy safety, s1 auth, e1 exam rules, m3, g1 scoring, r1 roles, m4 to m6.
10. Open: the owner's questions in PRD, ERD and ARD decide the details (TRD section 4).
