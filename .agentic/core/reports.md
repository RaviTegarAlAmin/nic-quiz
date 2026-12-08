# Report formats

Keep reports short. No file dumps. Paths as `file:line`.

## Engineer report

```
TASK: T012 Short title
RESULT: done | blocked | NOT RUN | continue
CHANGED: path/one.php, path/two.blade.php   (what changed, one line each)
RAN:
  $ <exact command>
  <real output, trimmed to the lines that prove it>
NOT RUN: <what could not be run, why, and the exact command for the owner>   (omit if none)
DEVIATIONS: <where you left the spec or a toolkit default, and why>          (omit if none)
OPEN: <questions or follow-ups for the owner>                                 (omit if none)
CONTINUE: done: <...> | left: <files, in order> | know: <what the next engineer needs>   (only with RESULT: continue)
```

## Code review report

```
REVIEW: T012 (diff <base>..<head>)
VERDICT: pass | fix | block
FINDINGS:   (most severe first; omit the section if none)
  1. [bug|risk|spec|style] file:line - what is wrong - what input or state shows it - suggested fix
CHECKED: <what you ran or read to reach the verdict>
```

- `pass`: nothing that must change. `fix`: findings the engineer can fix. `block`: needs the owner.
- Report only what you can point to in the code. No general advice.
- One round: list every finding you have now. A second review only checks that the listed
  findings are fixed and that the fixes broke nothing; it does not open new style points.

## Security review report

```
SECURITY: T012 | milestone <slug>
VERDICT: pass | fix | block
SECRET SCAN: $ <command>  -> clean | <n> findings (file:line, rule; never print the secret)
DEPENDENCY AUDIT: $ <command> -> clean | <n> advisories (package, severity, fixed in) | NOT RUN: why
FINDINGS:
  1. [critical|high|medium|low] file:line - weakness - how it is reached - fix
```

## Test report

```
TESTS: T012
ADDED: tests/Feature/FooTest.php (what it proves, one line each)
RAN:
  $ <exact command>
  <summary line and any failures>
```

## Orchestrator result line

The last line of an unattended task session, read by the runner:

```
RESULT: done|blocked task=T012 rounds=<fix rounds used> note=<one short phrase>
```

## Next-batch proposal (milestone close)

Written under `## Proposed` in `docs/TASKS.md`:

```
### After <slug> (proposed <date>)
Recommended order: P1, P3, P2
- P1 | fix | boilerplate | Title | why: <one line, with file:line or the review finding it comes from>
- P2 | feat | hard | Title | why: <which goal in GOALS.md it moves>
- P3 | enhance | boilerplate | Title | why: ...
```
