# How we work: the build loop

> **Paused since 2026-12-23.** Only the setup is done. The loop starts when the owner says so.

```text
 1. Fix first   develop red, or an open pull request red?  -> fix it before anything else
 2. Pick        lowest open issue in the current milestone, `agent-ready`,
                everything in "Blocked by" closed, not `needs-decision`
 3. Build       branch from develop -> tests -> code -> docs and help -> all checks green
 4. Ship        pull request into develop, body has "Closes #<issue>"
 5. Merge       CI runs every test. All green -> CI squash-merges, deletes the branch, closes the issue
                Red -> fix and push; after 3 failures on the same problem, stop and ask
 6. Repeat      from step 1, with the new develop
 7. Milestone   all issues closed -> pull request develop -> main with release notes -> the owner merges
```

One issue at a time: the next branch starts only after the last one has merged.

| | Agent and CI | Owner |
| --- | --- | --- |
| Issues, code, tests, docs, pull requests | yes | |
| Merge into `develop` | yes, when green | can stop one with the `hold` label |
| Answer `needs-decision` issues | | yes |
| Merge `develop` into `main` (goes to the server) | | yes |

## Never

- Push to `develop` or `main`, force-push, skip or weaken a test to get green.
- Invent a business rule, use real data, commit a secret, or touch the server.

## Automation

| Workflow | Does |
| --- | --- |
| `ci.yml` | All tests; then merges into `develop`; then tests `develop` again |
| `deploy.yml` | On a push to `main`: tests, builds, deploys. Off until `DEPLOY_ENABLED` is `true` (issue #15) |

`scripts/github/issues.py create <owner>/<repo>` created the issues; `render` rebuilds the plan pages.
