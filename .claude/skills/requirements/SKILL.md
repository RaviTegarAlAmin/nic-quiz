---
name: requirements
description: Turn a rough idea into a short spec and a sliced task list, by asking the owner. Use when a feature, fix or change is not yet clear enough to build, or when the owner asks to plan a milestone.
argument-hint: "[what to build]"
---

Requirements analysis for: $ARGUMENTS

This is a conversation with the owner; do it in this session, not in an agent. The project's own
rules win over this skill.

1. Read `docs/GOALS.md`, `docs/STATUS.md`, `.agentic.json`, and the code the idea touches.
2. Ask the owner only what you cannot find out yourself, a few questions at a time: who uses it,
   what they do, what must be true when it is done, what is out of scope, edge cases that change
   the design, and data or permissions involved.
3. Write `docs/specs/<slug>.md`, one page at most: goal, users, behaviour as numbered
   statements, out of scope, open questions. No implementation detail the engineer can decide.
4. If it has a user interface, offer the `mockup` skill before slicing.
5. Slice it into tasks in `docs/TASKS.md` under a new `## Milestone: <slug> | status: proposed`,
   using the line format in `.agentic/core/workflow.md` section 3. For each task set the type
   (`fix`, `feat`, `enhance`, `chore`), the size (`boilerplate` or `hard`: `feat` and `hard` run
   on the stronger model, so tag honestly), a "done when" that can be checked by running
   something, and `after:` where the order matters.
6. Add or update the milestone in `docs/GOALS.md` with its "done when".
7. Show the owner the task list and ask for approval. Only when they say yes, change the header
   to `status: approved`. Do all of this in a worktree (`.agentic/scripts/wt.sh new plan-<slug>`)
   or, if the owner prefers for planning files, ask before writing to the main checkout.
8. Do not build. Building is started with the `run` skill.
