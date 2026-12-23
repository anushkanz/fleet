# Testing

| Part | Checks | When |
| --- | --- | --- |
| API | Pint, Larastan level 6, Pest on PostgreSQL | Every pull request |
| Staff app | ESLint, TypeScript, Vitest, Playwright, build, format | Every pull request |
| Docs | Links, issue list, help articles | Every pull request |
| OpenAPI | Regenerated spec and typed client match the committed files | Every pull request |
| Whole system | Playwright against the real API and app (issue #14) | Every pull request, and nightly |

- All jobs run on every pull request, so "all checks passed" always means the whole system.
- After a merge, CI runs again on `develop`. If it fails there, an issue labelled `type:error` is opened and the loop fixes it first.
- Tests use made-up data only.
