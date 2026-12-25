# Fleet: instructions for agents

Read before any task:

1. The GitHub issue: acceptance criteria and what it depends on.
2. [docs/02-architecture/overview.md](docs/02-architecture/overview.md): how the system is built.
3. [docs/00-goals/rules.md](docs/00-goals/rules.md): the business rules. Never invent one.
4. [docs/08-agents/how-we-work.md](docs/08-agents/how-we-work.md): the build loop.
5. [docs/07-operations/github-setup.md](docs/07-operations/github-setup.md): GitHub settings the loop needs.

Agents must use a `gh` login that can see `anushkanz/fleet`.

## Git

- Never commit to `develop` or `main`. Branch from the latest `develop` as `feature/<issue>-<name>` or `error/<issue>-<name>`.
- One issue, one branch, one pull request into `develop`. Conventional commits. Never force-push.
- CI squash-merges a pull request into `develop` when every check passes. Label it `hold` to stop that.
- `main` is what the server runs. Only the owner merges `develop` into `main`.

## Code

- `api/`: modules in `app/Modules/*`. Thin controllers: validate, authorise, Action, Resource. Permissions are checked in the API on every request.
- Money is whole cents in LKR. Mileage is whole km. Business dates are Asia/Colombo. Public ids are ULIDs.
- Records are cancelled with a reason, never deleted. Every business change is in the change history.
- `admin/`: no business rules. Calls the API through the server side only; the token never reaches browser scripts.
- Database rules that must never break (no double booking, one expense per fuel fill) are also database constraints.

## Checks

| Part | Commands |
| --- | --- |
| `api/` | `composer lint`, `composer analyse`, `composer test` (needs PostgreSQL) |
| `admin/` | `pnpm lint`, `pnpm typecheck`, `pnpm test`, `pnpm build`, `pnpm format:check` |
| `docs/` | `python3 scripts/check-docs.py` |
| OpenAPI | `bash scripts/check-openapi-drift.sh` |
| Dependencies | `bash scripts/check-audit.sh` |

## Done

Acceptance criteria met and tested, permissions tested for every role, module doc and `docs/CHANGELOG.md` updated, help article updated when a screen changes, CI green.

Never put secrets, real driver data or real invoices in the repository.
