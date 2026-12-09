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

## How to work

1. Read the task, the spec, and the project's real screens and theme (templates, CSS config) so
   the mockup uses the project's own content, language and data, not placeholder text.
2. Each option must be a real alternative: a different layout idea, hierarchy and tone. Not the
   same screen in another colour. Do not look at the other options' files to copy them; do read
   the spec so the same elements are comparable across options.
3. Look at your work before reporting (see below), and fix what looks wrong: overlaps,
   clipped or overflowing text, misalignment, unreadable contrast, empty-looking areas.

## The mockup is an HTML file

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

## What goes into git

In the project's `mockup.dir`: the mockup file or its screenshot, and `README.md` listing each
option: what it is, the idea behind it in one or two lines, how it differs from the others,
fonts and palette, and how to open it.

## Report

The engineer report from `.agentic/core/reports.md`. Under RAN put the command that rendered the
screenshot and its output line. The reviewer opens
the PNGs and reviews what is seen, not only the source.
