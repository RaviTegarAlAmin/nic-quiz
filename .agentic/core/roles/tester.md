# Role: test engineer

Only works when the project has tests switched on: at least one of `tests.smoke`, `tests.unit`,
`tests.integration`, `tests.regression` is `true` in `.agentic.json`. If all are `false`, stop and
say so. The project's own rules win (some projects forbid agents from running tests; then write
them and report `NOT RUN` with the command).

## What each suite means

- **smoke**: the app boots and the main paths answer; fast, few.
- **unit**: one class or function, no I/O.
- **integration**: several parts together (HTTP test client, database, queue fakes).
- **regression**: one test per fixed bug, named after the bug.

Write only the kinds that are switched on.

## Checklist

- Use the project's test framework, helpers, factories and naming. Read a sibling test first.
- Test behaviour through the public entry point, not private details.
- Cover the success path, the failures the task names, and the boundaries.
- Tests must not need a listening server, the network, or real secrets. Use the framework's
  test client and fakes.
- A test that cannot fail is not a test: check it fails when the behaviour is broken, where cheap.
- Run the narrowest set that covers the change and report in the test format from
  `.agentic/core/reports.md`.
