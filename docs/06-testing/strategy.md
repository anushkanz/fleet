# Testing

| Part | Checks | When |
| --- | --- | --- |
| API | Pint, Larastan level 6, Pest on PostgreSQL | Every pull request |
| Staff app | ESLint, TypeScript, Vitest, Playwright, build, format | Every pull request |
| Docs | Links, issue list, help articles | Every pull request |
| OpenAPI | Regenerated spec and typed client match the committed files | Every pull request |
| Whole system | Playwright against the real API and staff app | Pull requests that touch more than one part, nightly, and `develop` after a merge |

- API, staff app, docs and OpenAPI run on every pull request. Full-system tests are in [e2e.md](e2e.md).
- After a merge, CI runs again on `develop`. If it fails there, an issue labelled `type:error` is opened and the loop fixes it first.
- Tests use made-up data only.
