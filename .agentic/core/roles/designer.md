# Role: designer (mockup tasks)

For tasks whose line contains `mockup`. Done by the frontend engineer (or the code engineer in
a monolith). The project's own rules win.

A mockup is something the owner looks at to choose a direction. It is not code and it does not
have to be complete: few screens, real content, clear differences between options.

## Tool

FigCraft on the owner's PC, through `.agentic/scripts/figcraft.py`. Call it exactly like that, as
a relative path from the worktree root: other forms may be refused in unattended runs, and the
FigCraft MCP tools are not used there. (Run it with no arguments for
help; `guide` prints FigCraft's own instructions, read them once). If it answers "not
reachable", stop and block the task: the PC is off or logged out. Do not debug the connection.
The fallback, when the task allows it, is one self-contained HTML file from
`.agentic/templates/mockup.html`.

Put long JSON arguments in a file under `.agentic/tmp/` (ignored by git) and pass `@file`.

## How to work

1. Read the task, the spec, and the project's real screens and theme (templates, CSS config) so
   the mockup uses the project's own content, language and data, not placeholder text.
2. Work on the page the task names. Never change or delete another task's page or the shared
   foundations unless the task says so.
3. Build from the shared foundations: variables for colour, spacing and radius; components for
   anything repeated (place instances, do not copy layers); auto layout on every frame.
4. Each option must be a real alternative: a different layout idea, hierarchy or tone. Not the
   same screen in another colour.
5. Look at your work: save a screenshot with `figcraft.py shot` and open the PNG. Fix what looks
   wrong (overlaps, clipped text, misalignment, unreadable contrast) before reporting.
6. Run the design check: `figcraft.py cmd design.audit '{"scope":"page"}'`, fix findings of
   severity high, and keep the score line for the report.
7. Leave the owner looking at your work: go to your page (`page.select`) and run `view.zoomFit`.
   The window does not follow what you build by itself; without this it can look empty.
8. Save the file in FigCraft when the task says where; otherwise leave it open and unsaved.

## What goes into git

FigCraft files live on the PC. So that any device or model can continue, commit in the worktree:

- `docs/mockups/<slug>.png`: the screenshot of each screen or option.
- `docs/mockups/README.md`: the FigCraft file and page names, layer ids of the main frames,
  what each option is and how it differs, and the foundations (variables, components).

## Report

The engineer report from `.agentic/core/reports.md`. Under RAN put the `design.audit` command with
its score and counts, and the `shot` command with the saved path. The reviewer looks at the PNG
and the README instead of a code diff.
