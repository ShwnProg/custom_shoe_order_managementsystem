# Products and Inventory

Admin uses **Products** to define products, colors, sizes, prices and photos, and **Inventory** to change available quantities later. Customer/Admin remain the only roles.

## Product setup

Add Product supports up to eight color groups. Each group has an optional photo shared by its sizes, an optional price override, and simple Size + Initial stock rows. Add only the sizes you offer using Add size; 0 creates an offered size with no available stock. Optional description, cover photo and badge stay collapsed to keep the form compact.

Product creation, all groups, photos, opening quantities, history and the submission receipt commit in one transaction. Replaying a successful form cannot create another product or apply initial stock again. A failed group rolls everything back. Photos are limited to JPG/PNG/WebP, 2 MB each and 6000 × 6000 pixels; the UI limits combined uploads to 6 MB.

Add Variant uses the same groups to add a new color or new sizes for an existing color. Already listed sizes cannot be added again; use Manage stock for those sizes. Product listings are grouped into one card per color, with sizes collapsed. Existing color photos remain unless replaced. Editing variants changes details/photo/price; stock changes are rejected and directed to Inventory. Restoring a removed combination retains its quantity; subsequent changes belong in Inventory.

## Stock movements

Search Inventory by product, color, size or SKU. The totals match the filter. Select Stock In or Stock Out, enter a positive whole number and a reason, then review the before/after balance in a Stock In or Stock Out modal on the same page. Cancel or Escape closes it without saving. Stock Out cannot exceed available stock; quantity limits are 0–99,999 per variant.

The server checks Admin access, CSRF, the latest quantity and the submission key under a database row lock. Retries of the same movement do not apply twice. A stale form asks the Admin to review current stock. Search/filter context stays intact after saving.

History records opening balances, initial stock, manual adjustments and order activity with quantity before/after, account, date, reason and order link when available. Product/variant removal preserves these records. All-history tables are paginated; mobile cards expose actions without horizontal scrolling.

Existing order reservation stages are preserved: delivery COD reserves at checkout; reference orders using VELTRA shoes reserve at quote acceptance; prepaid ready-to-wear orders reserve at Admin confirmation after verified payment. Eligible cancellations return reserved quantities once. Do not manually Stock Out a sale again. Payment/refund/QC/inspection rules are unchanged.

## Message correction

Server messages render hidden, including product/variant errors, so the old inline banner cannot paint before the deferred toast script loads. SweetAlert2 shows the current message once; submission/page exit closes stale popups. Native/no-JavaScript fallback messages remain available. Inline field validation stays next to its input.

## Upgrade and verification

Migration 028 adds movement history and catalog submission receipts. Existing quantities are captured as opening balances without changing stock. It was applied locally after a verified private database snapshot; variant rows were compared before/after and were unchanged.

Verification included nine targeted regression tests, 61 simulated payment checks, PHP/JavaScript syntax checks, actual multi-color creation and Stock In/Stock Out through the browser, confirmation dialogs, mobile layouts, retained filters, and one toast with zero visible old banners. Tests used disposable databases; real orders were not changed.

Modal saves were also tested through the actual UI, including detection and correction of a conflict with the generic duplicate-submit guard. Four targeted regression tests passed after the simpler size-row change.

The local production-readiness check still reports development hosting, a privileged database account, Admin MFA enrollment, HTTPS payment return configuration, live-payment authorization and external acceptance evidence as incomplete. This feature does not enable live payments or establish production readiness.

## Grouped inventory browsing

Available stock groups complete shoes into expandable cards, paginated by six products rather than individual sizes. Color buttons show the corresponding photo and compact size cards. Searches and availability filters show matching sizes only, with counts labeled accordingly. Color selection and expanded cards are remembered within the current browser session. Movement history has its own navigation tab.

Each size has one Adjust stock action. Its modal offers Stock In and Stock Out, before/after quantities, quantity validation and a required reason. Stock Out is disabled at zero stock. The existing transactional movement service, authorization, CSRF, stale-balance checks and idempotent submission keys remain in use. Without JavaScript, color panels and the server stock adjustment form remain available.

Inventory card summaries now include a color-aware thumbnail, distinct size counts (rather than counting each size once per color), low-stock and unavailable option badges, total available pairs, and explicit View sizes / Hide sizes labels. The whole summary remains a native keyboard-operable disclosure. Desktop and 390 px mobile layouts, keyboard toggling and thumbnail/color synchronization were checked in the disposable preview.

The expanded color section uses responsive size tiles with separate size and quantity labels, explicit In stock / Low stock / Out of stock text, and a direct Adjust stock action. Mobile uses two columns and a compact selected-color preview. Desktop/mobile rendering and the correct variant context in the adjustment modal were verified.

## Admin-entered sizes and variant removal

Product creation, adding colors/sizes and editing a variant accept whole supplier shoe sizes from 1 to 99 instead of a fixed 36–45 dropdown. The service reuses an existing size record or creates it within the same transaction as the variants and initial stock. Duplicate color/size combinations and repeated batch sizes are rejected. Sizes are only offered for products/colors with an active variant; creating a catalog size never creates variants on other shoes. Existing size-ID submissions remain compatible.

No centimeter conversion is inferred for a new supplier size: zero in the legacy required sample measurement column represents unknown, and storefront size guides display an em dash for it. Fractional sizes and named size systems are outside the current whole-number schema.

Product color cards expose Manage sizes with the first color expanded. Each size has Edit and Delete variant actions with a contextual confirmation dialog. Removal hides the variant while retaining its row, quantity, order references, color photo and inventory movements. Stale version/quantity checks prevent deletion against a changed variant.

Verification: dynamic-size, inventory-workflow and variant-management tests pass. Actual browser checks covered creating sizes 35/46 with stock, duplicate-size feedback, Cancel/confirm deletion, and adding size 47 to an existing color in a disposable database.

## Product editing workspace

Edit Product now has one product identity and two persistent sections: Product details and Colors & sizes. Only the selected section is visible. Switching sections in the browser keeps unsaved form values; explicit section URLs also work without JavaScript. Variant edit/add links and save redirects select Colors & sizes. Product detail validation keeps the details form visible. The details save button specifies its scope; variant actions retain independent saves and the inventory stock workflow. Mobile variant actions use equal-width Edit/Delete controls without table overflow.

## Add color/size modal

In Edit Product, Add color / size opens the existing variant-group form in an accessible native dialog on the same page. The form is moved rather than copied, preserving photo previews, dynamic size-row behavior and submission keys. The dialog shows the product name, sticky header/actions, a mobile layout, keyboard focus containment and Escape/Cancel dismissal with focus returned to the trigger. Closing and reopening keeps draft entries; submitting uses the existing validated, transactional POST workflow. Direct add links and validation failures automatically reopen the dialog with posted values and an inline error. Without JavaScript, the direct add route still renders the normal form.

Browser verification covered adding size 46 to an existing color with stock, Add/Remove Size, Cancel/reopen with retained input, successful save and redirect, 390px mobile layout without horizontal overflow, Escape and focus return. No real product data was changed in verification.
