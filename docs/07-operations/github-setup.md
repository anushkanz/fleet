# GitHub setup

The build loop uses GitHub issues, pull requests and CI. These settings have to be in place before `run-loop` can start. Local machine setup is in [local-setup.md](local-setup.md).

Repository: [anushkanz/fleet](https://github.com/anushkanz/fleet)

## Accounts

| Account | Role |
| --- | --- |
| `anushkanz` | Owns the repository. Git over SSH on this Mac uses this account |
| `anutwgnz` | Collaborator with write access. `gh` and Cursor GitHub tools use this account |

`anutwgnz` must be invited **and must accept**. Until then, `gh` cannot see the private repository.

Agents must use a `gh` login that can see `anushkanz/fleet`. Check with:

```bash
gh auth status
gh issue list --repo anushkanz/fleet
```

The second command must list issues. A 404 means the signed-in account cannot see the repo.

## Owner settings

These were applied on 2026-12-24.

| Setting | Required value | Why |
| --- | --- | --- |
| Default branch | `develop` | Nightly CI and new pull requests target the working branch |
| Merge commits | Off | The loop squash-merges only |
| Squash merging | On | CI squash-merges into `develop` |
| Rebase merging | Off | Keeps history linear |
| Automatically delete head branches | On | Feature branches go away after merge |
| Actions workflow permissions | Read and write | CI merges, closes issues and re-runs `develop` |
| Allow GitHub Actions to create and approve pull requests | Off | The loop opens pull requests itself |
| Collaborator `anutwgnz` | Write | Agents read issues and open pull requests |

Do **not** require a human approval on `develop`. CI squash-merges a green pull request unless it is labelled `hold`.

Owner path: Settings → General for the default branch and merge options. Settings → Actions → General for workflow permissions. Settings → Collaborators for access.

## Branch protection

This repository stays on the personal `anushkanz` account.

On a private personal repository, GitHub does not enforce rulesets or classic branch protection. `main` and `develop` are unprotected, so a direct push is currently possible. The project rule still stands: never push to `develop` or `main`. Work goes through a pull request.

To enforce protection later, move the repository into a GitHub Team or Enterprise organisation, then protect `main` and `develop`: pull request required, CI must pass, no force-push. Still do **not** require a human approval on `develop`.

## What can wait until later

These are not needed to start the loop:

- `deploy.yml`, deploy secrets and `DEPLOY_ENABLED` (issue #15)
- OpenAPI in `docs/04-api` (issue #7)
- Help articles in `docs/help` (issue #13)
- A Cloudflare R2 bucket and an email sending account (before the first deploy)

## After this page

Development stays paused until the owner unpauses. The first loop step is to finish issue #2, not start #3. Pull request [#53](https://github.com/anushkanz/fleet/pull/53) is still a draft and labelled `hold`.
