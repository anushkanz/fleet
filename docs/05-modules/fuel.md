# Fuel

Fuel fills and km per litre.

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/fuel` | `fuel.manage` or `fuel.enter` | List fuel fills, including cancelled ones |
| `GET` | `/api/v1/fuel/{id}` | `fuel.manage` or `fuel.enter` | Open one fill |
| `POST` | `/api/v1/fuel` | `fuel.manage` or `fuel.enter` | Save one fill |
| `PATCH` | `/api/v1/fuel/{id}` | `fuel.manage` or `fuel.enter` | Correct a fill that is not cancelled |
| `POST` | `/api/v1/fuel/{id}/cancel` | `fuel.manage` or `fuel.enter` | Cancel with a reason. There is no delete route |

- Fields: date, vehicle, mileage, litres, cost, full tank or not, method (`card`, `coupon` or `cash`), the last four digits of a card when the method is card, the coupon number or code when the method is coupon, and a supplier. The supplier may be an existing list item or a new name, which is added if it is missing.
- A fill creates one expense, never two. The expense uses a category named Fuel, created if missing. The description is the method and litres, for example Cash 40.50 L. The expense starts as Invoice missing. Changing the fill changes the expense until it is reviewed. After review, a later fuel correction leaves the expense unchanged. Cancelling the fill cancels the expense with the same reason.
- The date is a calendar date in Asia/Colombo. Mileage is whole km. Cost is whole cents in LKR. Litres may have up to two decimal places.
- A fill stands alone. It is not tied to a trip.
- A card payment must include the last four digits. Only those four digits are kept.
- A coupon payment must include the coupon number or code. The code is kept on the fill only. It does not create a coupon stock record or a second expense. The fill still records litres and cost, and still creates the usual fuel expense.
- Km per litre is set on a full-tank fill that has an earlier full-tank fill: `(this mileage − previous full-tank mileage) ÷ every litre added after the previous full tank, including this fill`.
- If litres exceed the tank size, the fill is saved and `warnings` includes `tank_size`.
- Unusual use is any drop in km per litre against that vehicle's earlier full-tank fills. The fill is saved and `warnings` includes `unusual_use`.
- A transport manager may set an optional weekly quota on a vehicle. The week is Monday to Sunday in Asia/Colombo. Going over the quota saves the fill and adds `weekly_quota` to `warnings`.
- A clerk and a transport manager can list, create and correct fills. A super admin, an administrator and a senior manager cannot.
- After a month is closed, only the transport manager may create, correct or cancel a fill dated in that month, and a reason is required.
- Cancelled with a reason, never deleted. A cancelled fill cannot be edited and is left out of km per litre, unusual use and the weekly quota.
- Every change is kept in the history.
- The staff app `/fuel` screen lists fills for a chosen vehicle, with km per litre and any warnings. Cost is shown in LKR. A paper book line that has both litres and cost also saves a fill, using the line date, the vehicle, and a separate fuel mileage. Method, full tank, card last four, coupon number or code and supplier are chosen on the line. A new supplier name can be typed on the line. A transport manager also sees the vehicle fills on the vehicle page.
