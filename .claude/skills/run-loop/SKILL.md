---
name: run-loop
description: Run the build loop. Fix red pull requests, then build the next ready issue end to end until it has merged into develop. Use for "run the loop", "continue", "next task".
---

Follow `docs/08-agents/how-we-work.md`.

1. `git fetch --prune && git switch develop && git pull --ff-only`. Check the last CI run on `develop` and all open pull requests. Fix anything red first.
2. Take the lowest-numbered open issue in the lowest open milestone that is `agent-ready`, not `needs-decision` or `in-progress`, with every "Blocked by" issue closed. Label it `in-progress`.
3. `git switch -c feature/<issue>-<name>`. Read `docs/00-goals/rules.md` and the module docs. A missing business rule: comment the question, label `needs-decision`, take the next issue.
4. Write tests with the code. Test every role on every new route. Run all checks in `AGENTS.md`.
5. Update the module doc, `docs/CHANGELOG.md`, `docs/08-agents/progress-log.md`, and the help article when a screen changed.
6. Push, open the pull request into `develop` with `Closes #<issue>`. CI merges it when green.
7. When it has merged, go to step 1. Stop when nothing is ready, or after 3 failures on the same problem, and report.
