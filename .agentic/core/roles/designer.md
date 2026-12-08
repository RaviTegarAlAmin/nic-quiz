# Role: designer (mockup tasks)

For tasks whose line contains `mockup`. Done by the frontend engineer (or the code engineer in
a monolith). The project's own rules win.

A mockup is something the owner looks at to choose a direction. It is not production code and
it does not have to be complete: few screens, real content, clear differences between options.

## Use the design skills

Design quality is the point of the task. Before designing, load the design skills this
environment has (Skill tool) and follow them: `frontend-design` for the aesthetic direction and
typography, `impeccable` to critique and polish, `design-taste-frontend` if present. If a skill
needs a tool that is not available here (a browser extension, a path you may not use), follow
its guidance and skip that tool. If no design skill exists, say so in the report.

Commit to the direction the task names and push it: a mockup that looks like a default
template has failed, even if nothing in it is broken.

## How to work (both routes)

1. Read the task, the spec, and the project's real screens and theme (templates, CSS config) so
   the mockup uses the project's own content, language and data, not placeholder text.
2. Each option must be a real alternative: a different layout idea, hierarchy and tone. Not the
   same screen in another colour. Do not look at the other options' files to copy them; do read
   the spec so the same elements are comparable across options.
3. Look at your work before reporting (see each route), and fix what looks wrong: overlaps,
   clipped or overflowing text, misalignment, unreadable contrast, empty-looking areas.

## Route: HTML file (works with the owner's PC off)

- One self-contained file per mockup in the project's `mockup.dir`: inline CSS and JS, no build
  step, no framework download. The only external request allowed is one web-font stylesheet
  (with a sensible fallback stack), because typography carries the design.
- Start from `.agentic/templates/mockup.html` only for the skeleton; replace its styling.
- Realistic sample data; states that matter shown on the page; works at 1440 wide and does not
  break at 390 wide.
- **Look at it:** `html-shot <file.html> <out.png> [width]` renders the full page to a PNG
  (it prints warnings for horizontal overflow, failed loads and script errors). Open the PNG
  with the Read tool. Do this at 1440 and at 390. If `html-shot` is not installed, report
  NOT RUN for the visual check.
- Commit the HTML and the 1440 screenshot (`<name>.png`) next to it.

## Route: FigCraft (needs the owner's PC on and logged in)

- Through `.agentic/scripts/figcraft.py`. Call it exactly like that, as a relative path from the
  worktree root: other forms may be refused in unattended runs, and the FigCraft MCP tools are
  not used there. Run it with no arguments for help; `guide` prints FigCraft's own instructions,
  read them once. Put long JSON arguments in a file under `.agentic/tmp/` (ignored by git) and
  pass `@file`.
- If it answers "not reachable", stop and block the task with the note `environment: FigCraft
  not reachable`. Do not debug the connection and do not switch route unless the task allows it.
- Work on the page the task names. Never change another task's page or the shared foundations
  unless the task says so. Build from the shared variables and components; place instances, do
  not copy layers; auto layout on every frame.
- **Look at it:** `figcraft.py shot <out.png>` and open the PNG. Then
  `figcraft.py cmd design.audit '{"scope":"page"}'`; fix findings of severity high.
- Leave the owner looking at your work: go to your page (`page.select`) and run `view.zoomFit`.
  The window does not follow what you build by itself.
- FigCraft files live on the PC, so commit the screenshot and write the file and page names and
  main layer ids into the mockups README.

## What goes into git

In the project's `mockup.dir`: the mockup file or its screenshot, and `README.md` listing each
option: what it is, the idea behind it in one or two lines, how it differs from the others,
fonts and palette, and how to open it.

## Report

The engineer report from `.agentic/core/reports.md`. Under RAN put the command that rendered the
screenshot and its output line (and for FigCraft the `design.audit` score). The reviewer opens
the PNGs and reviews what is seen, not only the source.
