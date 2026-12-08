# Tasks

The queue. Format and rules: `.agentic/core/workflow.md` section 3.

`- [ ] T001 | fix|feat|enhance|chore | boilerplate|hard | Title | done when: <check> | after: T000`

States: `[ ]` todo, `[~]` doing, `[x]` done, `[!]` blocked. Only the owner sets a milestone to
`status: approved`. Nothing under "Proposed" is ever run.

## Milestone: m1-mockup-options | status: approved
Spec: `docs/specs/m1-mockup-options.md`

- [x] T001 | chore | hard | mockup: Foundations page in FigCraft (review settings, Theme and Scale variables, six components) | done when: page Foundations exists, design.audit on it has no high finding, docs/mockups/foundations.png and docs/mockups/README.md are committed
- [x] T002 | feat | hard | mockup: Option A - Tenang, single-page HTML (dashboard + component sheet) | done when: docs/mockups/option-a-tenang.html and .png are committed, html-shot at 1440 reports no overflow or load warning, README has its entry | after: T001
- [x] T003 | feat | hard | mockup: Option B - Arena, single-page HTML (dashboard + component sheet) | done when: docs/mockups/option-b-arena.html and .png are committed, html-shot at 1440 reports no overflow or load warning, README has its entry | after: T001
- [ ] T004 | feat | hard | mockup: Option C - Rapor, single-page HTML (dashboard + component sheet) | done when: docs/mockups/option-c-rapor.html and .png are committed, html-shot at 1440 reports no overflow or load warning, README has its entry | after: T001

## Proposed

