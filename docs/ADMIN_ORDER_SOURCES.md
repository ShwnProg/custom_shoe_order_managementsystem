# Admin order sources

The existing admin route now provides an expandable **Manage Orders** group. Its button only toggles the submenu; the three links select server-filtered queues.

| View | URL query | Authoritative records |
| --- | --- | --- |
| 3D Design Orders | `view=studio` | `custom_design_requests.shoe_source = 'studio'` |
| Ready-Made Orders | `view=ready` | Parent rows in `ready_pair_orders`; variants remain in `ready_pair_order_items` |
| Customization Requests | `view=requests` or the existing default URL | `custom_design_requests.shoe_source IN ('own','catalog')` |

IDs, references, snapshots, prices and submission keys are unchanged. No database migration or rewriting of existing records is required. Saved designs, drafts and carts are never queried as submitted orders. Classification does not inspect design names, previews or user notes. Explicitly incompatible source/detail URLs return 404; legacy `?request=ID` links infer the actual stored source and retain the existing detail workflow. Unsupported views and status values return 400 after authorization. An unexpected historical source is identified as unclassified and cannot be processed through the detail page until reviewed; it is not guessed from labels or image content.

Both custom submission queues retain existing quote/revision/payment/workshop/fulfillment actions. Shared operational queues continue to include both reference and 3D submissions, with source labels. The 3D queue includes submitted preview thumbnails and template names; detail rendering uses its submitted configuration and existing presentation refresh mechanism, not the current account-saved design. Search, status and pagination are applied within the selected source before page slicing. Detail forms preserve list context through existing POST redirects.

Ready-made list/detail pages expose original variant snapshots, quantities, contact/fulfillment information, payment method and parent-level prices. Multi-item purchases appear once per parent order. The detail reuses the existing customer summary, but excludes its customer-only cancel form. Customer cancellation, stock restoration and checkout code remain unchanged. Payment Verification links relevant awaiting/paid ready-made records; the unfiltered Fulfillment view links existing COD/paid records. Those supplemental sections display at most 25 rows and link to the full paginated ready-made queue. They do not present a ready-made payment state as proof of shipment or workshop progress.

Dashboard review counts are separated into reference requests and 3D submissions; ready-made counts explicitly include all payment states. Existing operational counts describe custom requests. No financial amounts are summed across line-item joins. Existing mixed checkout creates one ready-made parent (with its lines) plus individual custom request submissions in the existing transaction. There is no persisted shared parent linking those different source tables; this change preserves that behavior without fabricating another order/payment group.

The order menu automatically expands on source lists and details, highlights the corresponding child, and remembers expansion on other admin pages in account-scoped session storage. Native buttons support Enter/Space, `aria-expanded` tracks visibility, and hidden submenu links cannot receive focus. The mobile sidebar focus trap excludes hidden controls; the closed mobile sidebar is inert. Existing mobile escape/overlay dismissal and confirmation dialogs remain available. CSS follows the flat neutral admin style.

## Verification

`tests/admin-orders-browser.test.cjs` creates and removes its own isolated database. Its fixtures include 27 submitted 3D configurations, two reference requests, a separately edited saved design, and 27 two-line ready-made orders. Checks cover menu state, keyboard/mobile focus, direct/legacy links, source isolation, filtered empty states, source pagination, submitted snapshot independence, one parent row per ready-made purchase, unchanged totals/item counts, and admin access restrictions. Screenshots use an actual rendered template preview as the fixture's submitted image.

The existing `tests/custom-request-browser.test.cjs` passed after the change. It exercises custom requests, both 3D templates, quotes/revisions, payment/production/fulfillment, ready-made checkout and cancellation/stock behavior, customer My Orders, admin details, ownership, CSRF and duplicate-submission protections. PHP syntax and changed-file whitespace checks passed. Actual desktop and mobile captures are under `artifacts/admin-orders/`.

Final focused verification also passed after checking persistent expansion on Dashboard/Products, mobile Tab wrapping and Escape dismissal, and a signed-in customer's rejection from ready-made admin details. Both browser suites reported no page errors. Desktop source lists and mobile menu/list screenshots were inspected directly.

Run `node --test tests/admin-orders-browser.test.cjs` and `node --test tests/custom-request-browser.test.cjs` to reproduce the checks.

## Existing limitations

Ready-made orders currently record only awaiting payment, COD pending, paid and cancelled states. There is no ready-made admin payment-verification transition, receipt workflow, production history or shipment/pickup completion tracking in the source system. These views are read-only for that source and do not invent those actions or mark payments received. Customer cancellation remains available through its existing authorized workflow. Implementing further ready-made operations requires a separate deliberate workflow design. No new limitation was found in the two custom-submission workflows.
