# Agent instructions

For any coding agent or LLM tool working in this repo.

1. **This project's own rules win.** Read them first if they exist: `CLAUDE.md`, `.agents/`,
   `.ai/rules/`, `README.md`. Where they differ from the toolkit files below, follow the project.
2. Then read `docs/STATUS.md` (where things stand), `.agentic.json` (project choices and check
   commands) and `.agentic/core/workflow.md` (how work is done here).
3. Role checklists and report formats are in `.agentic/core/roles/` and `.agentic/core/reports.md`.

The rules that hold even if you read nothing else:

- Make changes in a worktree (`.agentic/scripts/wt.sh new <slug>`), never in the main checkout.
  Never merge into or push the base branch; the owner merges.
- Before reporting a task done, run the changed path and show the command and its output. If it
  cannot be run, say NOT RUN and why. Nothing may listen on a port.
- Always ask the owner first: deploys, anything touching secrets, force pushes, deleting data,
  creating or publishing public repos, anything outside this workspace.
- State goes in git: rewrite `docs/STATUS.md` at the end of a session, add decisions to
  `docs/DECISIONS.md`. Never commit session logs, transcripts or secrets.
- Run only tasks from an approved milestone in `docs/TASKS.md`.
