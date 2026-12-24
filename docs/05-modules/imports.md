# Import

Spreadsheet import for vehicles, drivers and documents.

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/imports` | `vehicles.manage`, `drivers.manage` or `documents.manage` | List imports |
| `GET` | `/api/v1/imports/templates/{kind}` | The matching manage permission | Download a CSV or Excel template |
| `POST` | `/api/v1/imports/{kind}/preview` | The matching manage permission | List every problem by row. Nothing is saved |
| `POST` | `/api/v1/imports/{kind}` | The matching manage permission | Save every row, or save nothing |
| `POST` | `/api/v1/imports/{id}/undo` | The matching manage permission | Cancel an unused import with a reason |

- There is one template each for vehicles, drivers and documents. Each is CSV or Excel.
- Vehicle headings: registration number, type, group, fuel type, ownership, status, tank size and current mileage. Type, group and fuel type are list names.
- Driver headings: name, contact details, licence number, licence classes and licence expiry. Licence classes are separated by commas.
- Document headings: registration number, type, number, start date, expiry date and file name.
- Documents still need a file. Upload the files first, then put each file name in the spreadsheet.
- Preview lists every problem by row. A save with any problem imports nothing.
- A registration number that already exists, ignoring spaces, hyphens and case, refuses the whole import. An existing driver licence number does not.
- An import can be undone while unused. It is used after a later edit, a job, a trip, a renewed document, or any later change.
- Undo cancels the imported records with a reason. Records are never deleted.
- Only a transport manager can import. Every change is kept in the history.
- The staff app Import screen downloads the templates, uploads document files, previews a spreadsheet, saves it, and undoes an unused import.
