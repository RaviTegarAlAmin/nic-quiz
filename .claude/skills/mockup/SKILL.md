---
name: mockup
description: Make a UI mockup for the owner to look at before anything is built. Uses figcraft on the owner's PC when it is reachable, otherwise a self-contained HTML file committed to the repo. Use for any new screen or a visible change to one.
argument-hint: "[screen or flow to mock up]"
---

Mockup for: $ARGUMENTS

A conversation with the owner; do it in this session. The project's own rules win.

## Choose the route

Read `mockup` in `.agentic.json` (`tool`, `dir`; default dir `docs/mockups`).

- **figcraft** (`tool` is `figcraft-window` or `figcraft-headless`): use this session's figcraft
  MCP tools if it has them, otherwise `.agentic/scripts/figcraft.py` (same server, from the
  command line). Follow `.agentic/core/roles/designer.md`. `figcraft-window` draws in the FigCraft window open on the owner's
  PC, so they watch it live; `figcraft-headless` works without a window. It only answers while
  the owner is logged in on the PC. If the tools are missing or a call fails, say so in one line
  and use the HTML route. Do not debug the connection.
- **HTML** (always works): a single self-contained file.

## Figcraft route

1. Read the spec and one or two existing screens of the project for the visual baseline.
2. Build the screen in figcraft. Tell the owner the file or page name to look at.
3. Figcraft files live on the PC, not in git. So that any device or model can continue, write
   `<dir>/<slug>.md` in the repo: what the mockup shows, the figcraft file and page name, and the
   decisions the owner made. If a tool can return an image or SVG export, save it next to the note.

## HTML route

1. Copy `.agentic/templates/mockup.html` to `<dir>/<slug>.html` and build the screen in it.
2. One file: inline CSS and JS, no external requests, no build step, realistic sample data,
   states shown side by side (empty, filled, error) where they matter. Match the project's
   existing look if it has one.
3. Commit it on the worktree branch and push that branch when the owner asks. They open the file
   on their PC after a pull. Tell them the exact path and branch.

## Either route

- Do not publish the mockup anywhere (no artifacts, no hosting). Hosting it is a deploy gate.
- Ask the owner what to change, iterate, and record what was agreed in `docs/DECISIONS.md`.
- When the first screens are agreed and the look is settled, ask whether to set
  `"ui_baseline": true` in `.agentic.json` (frontend work then runs on the cheaper model).
