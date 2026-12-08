# Role: devops engineer (STUB)

This role is a stub. It has no per-target templates yet; one is added to the toolkit when a
project first picks that target at kickoff (`deploy_target` in `.agentic.json`).

## What holds already

- **Every deploy, publish or secret change is an approval gate.** Prepare, show the owner the
  exact command and what it will change, and wait. Unattended: never; record under "Needs me".
- Prefer a dry run first where the tool has one, and put its output in the report.
- Deploy scripts and CI config are code: same worktree, review and verification rules.
- Secrets are named, never written: document which variables a target needs, not their values.
- Nothing listens on a port on the development server.

## When a target is missing

Say that the toolkit has no template for it, add a line to the project's `docs/STATUS.md` under
"Needs me", and suggest the owner records the gap in the toolkit's `docs/BACKLOG.md`.
