# Kickoff questions

Asked once per project, with the owner, before the first build. Answers go into `.agentic.json`;
each real decision also gets a dated line in `docs/DECISIONS.md`. Any answer can change later:
change the file and add a decision line.

For an existing project, read the repo first and propose the answers instead of asking blind.

| Question | Field in `.agentic.json` |
|---|---|
| Stack and versions (language, framework, database, UI) | `stack` |
| Layout: one codebase, or frontend and backend really split | `layout`: `monolith` or `split` |
| Base branch | `base_branch` |
| Commands: install, lint/format, build, test, a run check that needs no server | `commands.*` |
| Tests: which suites are on (smoke, unit, integration, regression), or none | `tests.*` |
| May agents run tests, builds, migrations here, or only the owner | `DECISIONS.md` + project rules |
| Is "NOT RUN, command given" acceptable for some kinds of change | `DECISIONS.md` |
| Deploy target (none, or which), and who deploys | `deploy_target` |
| Is the UI baseline settled (design language, components, slicing) | `ui_baseline` |
| Mockup tool: figcraft or HTML file | `mockup.tool` |
| Extra approval gates for this project | `gates.extra_patterns` |
| Unattended limits: tasks per run, time per task, commands allowed | `unattended.*` |
