# Admin UI refinement

VELTRA retains its Arial typeface, flat white and neutral surfaces, square corners, existing icons, routes and workflows. This change adjusts presentation and navigation only; it does not require a database migration.

## Navigation

| Group | Items in order |
| --- | --- |
| Overview | Dashboard |
| Order operations | Manage Orders, Payment Verification, Production, Fulfillment |
| Catalog | Products, Templates & Options |
| Administration | Reports, Activity Log, Settings, Staff Permissions |

Manage Orders keeps its existing 3D Design Orders, Ready-Made Orders and Customization Requests children, active-state behavior and keyboard interaction. Groups with no permitted items are omitted. Notifications uses its existing page through a compact header link with the signed-in user's unread count. The sidebar brand stays visible while navigation scrolls independently.

## Shared presentation

- A shared type scale in `src/css/admin.css`: 22px page titles, 18px section headings, 16px panel headings, 14px body/control text, 13px labels and 12px metadata. Existing larger counters are retained with less surrounding space.
- Reduced competing bold text, consistent panel/form spacing, readable supporting text and explicit payment/production/fulfillment filter labels.
- More compact dashboard tiles, clearer order-summary emphasis and visually separated cancellation actions. Confirmation forms and reasons remain intact.
- Report amounts render as PHP with aligned numerical columns; statuses and methods have readable display names. CSV output and stored values remain unchanged.
- Header actions collapse to accessible compact controls on mobile. Tables scroll within their containers, and long values wrap.
- Duplicate panel headings are replaced by useful section titles such as Recent updates and Assign access.

## Verification and screenshots

`tests/admin-ui-browser.test.cjs` uses an isolated database and accounts. It visits every admin view, checks desktop/mobile overflow, direct detail links, menu order, active states, keyboard collapse/expand, mobile focus restoration, notification read actions, search/empty states, long names and role-restricted navigation. Screens are captured at 1366px desktop, 768px tablet and 390px mobile; long-value checks also cover 320px.

Before/after captures use the same fixture records and viewport sizes in `artifacts/admin-ui/before` and `artifacts/admin-ui/after`. Representative files are `dashboard-desktop.png`, `requests-desktop.png`, `detail-desktop.png`, `templates-desktop.png`, `reports-desktop.png`, `orders-tablet.png`, `navigation-mobile.png` and `detail-mobile.png`.

Relevant workflow regression checks remain in `tests/admin-orders-browser.test.cjs` and `tests/admin-operations-browser.test.cjs`. These cover scoped order lists and pagination, submitted configurations, mixed ready-made line items, payment proof/review, 3D revisions, settings and responsive layouts.

Visual review found crowded ungrouped navigation, dashboard tiles consuming excess height and raw report status codes. The updated captures show grouped navigation, more visible recent activity, readable report statuses and mobile actions that leave space for page titles.

No email, payment gateway, schema or business-rule changes are included. Wide reports intentionally retain horizontal scrolling inside their own table container. Verification uses Edge/Chromium; other browser engines and assistive technology have not been exhaustively tested.
