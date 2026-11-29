# Customer and Admin journey refinement

Implemented directly in the existing PHP/MySQL application. No schema migration or framework replacement is required.

## What to try

- **Customer → My Orders → order details:** category-specific progress, clear responsibility, and shortcuts to quote/payment/pickup sections. Received shoes awaiting inspection are waiting for VELTRA, including in the customer action filters.
- **Admin → Orders → Manage:** category progress, the next permitted area to review, payment/receipt/inspection/QC requirements, and clearly labeled internal admin notes. Existing permissions and backend transition checks remain authoritative.
- **Dashboard:** separate admin-action/customer-action counts with filtered queue links. Internal notes stay private. Personal assignments were retired; see TWO_ROLE_MODEL.md.
- **Checkout:** a concise review explanation, existing item/delivery/total breakdown, Card/COD switching, and secure-field loading/failure feedback.
- **Reference requests:** visual shoe/color/size selections remain intact. Uploads show filename/size, previews and replacement/removal controls. Review preserves the selected shoe, color, size, reference and notes.
- **Products → Edit:** variant count, available pair count, out-of-stock variant count, shared-photo explanation and mobile table guidance.
- **3D editor:** explicit editing-part context, price-per-pair context and visible saved/unsaved indicators. Calculated checkout pricing remains separate from reference quotes.
- **Reports:** collections, completed refunds and net collections are distinct. Net collections are not profit; on-screen PHP and exported centavo units are explained.
- **Closed orders:** original ready-to-wear totals, recorded payments/refunds and history remain visible. Cancellation does not request another payment or automatically issue a refund.

## Shared components

`OrderPresentation` and `flow-progress.php` are read-only presentation helpers. They do not authorize transitions; the existing order services and `OrderManagement` enforce rules. `journey.css` supplies scoped layout and interaction styles. `journey.js` manages focus for section shortcuts and the accessible customer cancellation dialog.

## Verification

- Nine targeted tests passed: order presentation, secure-field feedback, customer/admin journey rendering, database pagination, quote delivery, two-role access, variants, operations and fixed-price checkout.
- The payment simulator passed 61 checks without real-money operations.
- PHP syntax checks passed for 181 application files; changed JavaScript and Git whitespace checks passed.
- Actual desktop/phone browser checks covered customer and admin order details, dashboard queues, reports, variants, checkout total/payment-method switching, 3D part editing and review, reference file upload/review, cancellation-dialog focus/Escape/confirmation and closed-order history. A mobile status-text squeeze was found, corrected and retested.
- Tests used disposable data. Existing customer records were not modified, and live payments were not enabled.

External Stripe account/iframe acceptance with valid deployment credentials, production infrastructure and a complete production acceptance run remain separate release requirements. The complete legacy browser suite was not rerun.
