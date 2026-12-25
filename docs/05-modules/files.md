# Files

Private file storage for documents, invoices, expenses and incidents.

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `POST` | `/api/v1/files` | `documents.manage`, `invoices.enter`, `expenses.manage` or `expenses.enter` | Upload a PDF, JPG, PNG or HEIC up to 20 MB |
| `GET` | `/api/v1/files/{id}` | Those permissions, or `invoices.view` | Read file details |
| `POST` | `/api/v1/files/{id}/link` | Those permissions, or `invoices.view` | Create a short-lived link after the permission check |

- Development and tests use the local `files` disk. Production uses a private Cloudflare R2 bucket.
- The type is checked from the file contents, not from the name.
- There is no delete route. Files stay with the record they belong to.
- A super admin and an administrator cannot upload or open files. They do not change trips, expenses or documents.
- The staff app has a shared upload field. Vehicle documents and trip page photos use it. The browser never talks to storage.
- Every upload is kept in the history.
