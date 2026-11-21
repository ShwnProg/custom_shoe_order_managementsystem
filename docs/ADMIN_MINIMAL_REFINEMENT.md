# Minimal admin refinement

The dashboard now uses one four-part summary band, a five-item attention list and one recent-orders table. It removes the Work overview introduction, eight separate metric cards, the empty payment panel and separate recent-order sections. Arial, body text size, square corners, existing order routes and workflow actions are retained.

## Summary definitions and destinations

| Summary | What it counts | Destination |
| --- | --- | --- |
| Needs review | Submitted custom requests with status `under_review`, split into `studio` and `own`/`catalog` sources | Existing 3D and request queues with `status=review`; source counts are separate links |
| Payment review | Pending payment **entries**, including refund requests, attached to existing supported orders | Payment Verification with `status=entries`; each pending entry has its own row, scoped search and pagination |
| In production | Supported custom orders with status `in_production` | Production with `status=working` |
| Ready to fulfill | Custom orders at `quality_check` with a recorded QC pass, plus ready-made parent orders at `packing` with status `paid` or `cod_pending` | Fulfillment with `status=dispatch`, and Ready-Made Orders with `status=stage_dispatch` |

Order summaries count parent records, never individual cart lines. A mixed-item ready-made transaction contributes one order. Payment review deliberately counts submitted entries: two pending proofs on one order count as two entries, without duplicating an order or any money. No financial totals are computed from these summary counts.

In installations without the existing operations schema, payment review retains its legacy count of accepted unverified orders and labels the unit **orders**. Legacy QC readiness follows the original quality-check workflow. No migration or backfill is introduced by this refinement.

## Attention and recent activity

Needs attention prioritizes overdue workshop targets, then pending payment/refund entries, new designs for review, and receipt/inspection/production/QC/ready-made confirmation and dispatch tasks. It shows at most five rows, with references, source, action and date. View all opens links to the corresponding queues, including inspections, overdue work and ready-made preparation. Empty attention uses one line: “You’re all caught up.”

Recent orders combines the five most recently updated parent records across the three sources. On mobile it becomes compact stacked rows so statuses remain readable. Saved designs, drafts and unsubmitted carts are not queried. Ready-made rows show their recorded fulfillment stage where available; historical records with no stage retain their original payment status rather than inventing fulfillment progress.

Permissions determine which summaries, tasks, queue links and recent records are available. Inventory-only staff receive their existing product-management link instead of empty order summaries.

## Other presentation changes

- Shorter sidebar group gaps and 44px navigation targets; independent scrolling remains for expanded menus and smaller screens.
- Removed repeated introductions on order, ready-made and product lists.
- Secondary catalog/report explanations use accessible expandable help. Essential historical reconciliation notices, validation errors, financial consequences and confirmation reasons stay visible.
- Admin request-event history is expandable; submitted designs, quotes, payments and next actions remain available without opening history. Customer history behavior is unchanged.
- View all menus close on Escape, outside clicks and when another queue menu opens.

All new dashboard projections are read-only in `classes/AdminDashboard.php`. Added queue filters affect display only. No database schema, price, source snapshot, geometry, authentication or status-transition rule changes are included.

## Verification

`tests/admin-minimal-browser.test.cjs` captures identical fixture records at 1366 × 768 desktop, tablet and mobile sizes before and after. It also verifies populated and empty queues, overdue ordering, exactly four summaries, pending-entry versus parent-order counts, mixed ready-made line items, QC-pass boundaries, matching filter destinations, search, role-specific navigation, long values, mobile focus and overflow.

Existing regression coverage: `tests/admin-orders-browser.test.cjs` and `tests/admin-operations-browser.test.cjs`. Syntax checks cover the changed PHP. Actual screenshots are inspected in addition to automated assertions.

Screenshots are in `artifacts/admin-minimal/before` and `artifacts/admin-minimal/after`. Key files: `dashboard-desktop.png`, `dashboard-mobile.png`, `navigation-mobile.png`, `orders-tablet.png`, `dashboard-populated-desktop.png`, `dashboard-populated-mobile.png` and `dashboard-empty-desktop.png`. Populated/empty scenario captures are additional fixtures; the main before/after pairs use matching data.

Validation uses Edge/Chromium, not an exhaustive browser or assistive-technology matrix. Wide reports continue to scroll within their own container. Existing report date defaults use the PHP clock; the development PHP/database clocks can fall on different calendar dates, so the payment-report regression explicitly selects the database date. Timezone configuration is unchanged by this presentation task.
