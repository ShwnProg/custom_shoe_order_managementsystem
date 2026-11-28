# Quote delivery verification

28 November 2026

The quote transaction worked in a fresh browser flow, but notification panels were rendered only when a page loaded. A customer keeping a page open could therefore miss a newly sent quote when opening the notification panel. Failed quote submissions also redirected without restoring entered values and used generic success feedback.

Changes:

- Shared authenticated notification refresh for customers and admins: refresh on opening the panel, returning to the tab, and every 30 seconds while visible. Requests are scoped to the logged-in user and never trust a supplied user ID. Errors retain previously loaded content with clear retry guidance.
- Notification refresh does not reset the session's inactivity timeout.
- Quote success explicitly confirms customer availability in My Orders. Failed submissions preserve editable quote fields and display a warning inside the quote form. Pickup quotes keep delivery at zero; backend validation still rejects manipulated charges.
- Send Quote confirms through an explicit JSON submission with a sending state and duplicate-click protection. Required fields and server errors appear in the form. The form URL is read as an HTML attribute because the submit button is named `action`; this avoids the browser's named-control property collision. Enter-key submission still opens the confirmation modal, and Cancel leaves the request under review.
- Existing quote transactions, notifications, ownership rules, server-calculated shoe prices and 3D checkout rules remain authoritative. No real order was quoted or changed during this fix.

Verified with isolated data:

- Actual browser Send Quote confirmation → customer notification → quote details → Accept Quote → Awaiting Payment.
- A new notification appeared in an already-open customer page without a full reload.
- Invalid zero-value quote showed an explicit unsent warning, retained instructions, and sent successfully after correction.
- HTTP regression covers customer-owned and VELTRA catalog quotes, exact totals, private access, failed validation, repeated submissions, one notification per quote and inventory reservation exactly once on acceptance.
- Security, staff access and fixed-price 3D checkout regression suites passed. Changed PHP/JavaScript syntax and Git whitespace checks passed.

This verifies in-app quote delivery. No external email or payment was sent. The exact user-reported failure was not reproduced on an existing live order; existing records were inspected read-only.
