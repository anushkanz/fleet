# Help

Staff help is a set of JSON articles in `docs/help`.

| Path | Who | Purpose |
| --- | --- | --- |
| `/help` | Anyone who can reach the staff app | Search articles |
| `/help/{id}` | Anyone who can reach the staff app | Read one article |

- Each article has `id`, `title`, `summary`, `screens` and `body`. The file name matches `id`.
- The staff app copies those articles into `help-articles` before dev, test and build.
- `python3 scripts/check-docs.py` checks every article against `docs/help/schema.json` and fails when a screen has no article.
- Each screen has a ? button that opens its article.
- A signed-out visitor can read articles for sign-in, two-step, forgot password, set password and help.
- A signed-in person also sees articles for screens their role may open.
