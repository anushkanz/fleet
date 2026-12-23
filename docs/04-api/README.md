# API docs

| File | Role |
| --- | --- |
| [`openapi.json`](openapi.json) | Committed OpenAPI 3.1 document, generated from the API |

## Regenerate

From the repo root (`api/vendor` and `admin` packages installed):

```bash
php scripts/generate-openapi.php
(cd admin/packages/api-client && pnpm run generate)
```

CI fails if either file is out of date:

```bash
bash scripts/check-openapi-drift.sh
```

Do not hand-edit `openapi.json` or `admin/packages/api-client/src/schema.ts`.
