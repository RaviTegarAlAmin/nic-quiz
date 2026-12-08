# Tasks

The queue. Format and rules: `.agentic/core/workflow.md` section 3.

`- [ ] T001 | fix|feat|enhance|chore | boilerplate|hard | Title | done when: <check> | after: T000`

States: `[ ]` todo, `[~]` doing, `[x]` done, `[!]` blocked. Only the owner sets a milestone to
`status: approved`. Nothing under "Proposed" is ever run.

## Milestone: m1-mockup-options | status: approved
Spec: `docs/specs/m1-mockup-options.md`

- [!] T001 | chore | hard | mockup: Foundations page in FigCraft (review settings, Theme and Scale variables, six components) | done when: page Foundations exists, design.audit on it has no high finding, docs/mockups/foundations.png and docs/mockups/README.md are committed | blocked: FigCraft tools (figcraft.py, figcraft-window MCP) were denied permission in the unattended session
- [ ] T002 | feat | hard | mockup: Option A - Tenang, student dashboard | done when: page exists with a 1440-wide frame built from foundation instances in Theme mode A, no high audit finding, docs/mockups/option-a-tenang.png committed, README updated | after: T001
- [ ] T003 | feat | hard | mockup: Option B - Fokus, student dashboard | done when: page exists with a 1440-wide frame in Theme mode B, top navigation and next-exam hero, no high audit finding, docs/mockups/option-b-fokus.png committed, README updated | after: T001
- [ ] T004 | feat | hard | mockup: Option C - Rapor, student dashboard | done when: page exists with a 1440-wide frame in Theme mode C, icon rail and per-course progress, no high audit finding, docs/mockups/option-c-rapor.png committed, README updated | after: T001

## Proposed

