---
name: mockup
description: Make a UI mockup for the owner to look at before anything is built. A self-contained HTML file committed to the repo. Use for any new screen or a visible change to one.
argument-hint: "[screen or flow to mock up]"
---

Mockup for: $ARGUMENTS

A conversation with the owner; do it in this session. The project's own rules win.

## How

Read `mockup.dir` in `.agentic.json` (default `docs/mockups`) and follow
`.agentic/core/roles/designer.md`.

1. Copy `.agentic/templates/mockup.html` to `<dir>/<slug>.html` and build the screen in it.
2. One file: inline CSS and JS, no external requests, no build step, realistic sample data,
   states shown side by side (empty, filled, error) where they matter. Match the project's
   existing look if it has one.
3. Commit it on the worktree branch and push that branch when the owner asks. They open the file
   on their PC after a pull. Tell them the exact path and branch.

## Always

- Do not publish the mockup anywhere (no artifacts, no hosting). Hosting it is a deploy gate.
- Ask the owner what to change, iterate, and record what was agreed in `docs/DECISIONS.md`.
- When the first screens are agreed and the look is settled, ask whether to set
  `"ui_baseline": true` in `.agentic.json` (frontend work then runs on the cheaper model).
