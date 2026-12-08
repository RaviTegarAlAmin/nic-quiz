---
name: kickoff
description: Project kickoff with the owner. Records stack, layout, check commands, which test suites are on, deploy target, mockup tool and unattended limits in .agentic.json. Use once per project before the first build, or when one of those choices changes.
---

A conversation with the owner; do it in this session. The project's own rules win.

1. Read the repo first: manifests, lockfiles, CI config, instruction files, existing tests.
2. Go through the table in `.agentic/core/roles/kickoff.md`. For each row, propose the answer
   you found in the repo and ask the owner to confirm or change it. Ask blind only where the
   repo says nothing.
3. Point out every place where the project's own rules differ from the toolkit defaults (for
   example a project that forbids agents from running tests or builds) and ask how the owner
   wants verification handled there. Record the answer in `docs/DECISIONS.md`.
4. For `commands`, run each one once to prove it works without a listening server, and show the
   output. A command that does not work is left empty, with the reason in `docs/STATUS.md`.
5. For unattended runs, add the commands the project needs to `unattended.allow`, for example
   `"Bash(php *)"`, `"Bash(composer *)"`, `"Bash(npm *)"`, `"Bash(vendor/bin/*)"`.
6. Write `.agentic.json` (set `"kickoff_done": true`), one dated line per decision in
   `docs/DECISIONS.md`, and a first `docs/STATUS.md`.
7. If the deploy target has no template in the toolkit, say so; `devops-engineer` is a stub.
