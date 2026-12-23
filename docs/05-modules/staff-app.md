# Staff app

`admin/` is a pnpm workspace run with Turborepo.

| Folder | Holds |
| --- | --- |
| `apps/admin` | The Next.js app |
| `packages/ui` | Buttons, fields and notices. Colours and fonts are only in `src/tokens.css` |
| `packages/api-client` | Calls the API from the server side and turns its errors into one `ApiError` |
| `packages/config` | Shared TypeScript and ESLint settings |

- The browser never calls the API. Pages and actions on the Next.js server do.
- Every address sends `X-Robots-Tag: noindex` and pages carry the robots meta tag.
- `localStorage` and `sessionStorage` are blocked by ESLint.
- `next build` makes a `standalone` folder, which is what the server runs.
