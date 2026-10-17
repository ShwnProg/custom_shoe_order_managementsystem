# Customizer entry and working drafts

The previous customizer restored a single `soleform_custom_workspace_v1` value whenever the URL had no saved-design ID. Template entry therefore restored both the old configuration and its saved ID.

Template links now use `mode=new&template=white-court`. The workspace deep-copies the configured defaults and assigns a session UUID. It adds that UUID to the URL with `replaceState`; reload restores only that session. A later template click has no session UUID and always starts fresh.

Saved-design links use `mode=edit&design=<stable ID>&template=white-court`. They load the selected saved record into an independent working session. Save updates its ID. More → Save as New creates a separate record and switches the current session to that new ID. Missing, inaccessible and incompatible designs display recovery links instead of falling back to another configuration.

Unfinished sessions appear as Resume draft links on Templates and Saved Designs. These links explicitly carry `mode=resume&session=<UUID>`. Working drafts use `veltra_workspace_v2:<customer>:<session>`. A one-time migration copies the matching customer's legacy draft into a resumable session; it preserves the legacy value and never converts it into a saved record. Discard deletes only that session, and a migration marker prevents a discarded legacy draft from returning.

Authenticated PHP views supply their current customer identifier. The public sample storefront retains its existing demo customer scope. Existing saved records retain their storage key and owner; another customer's records are never reassigned during migration. Browser scoping is for this prototype only. Future PHP/MySQL repository endpoints must authorize reads and writes using the server session.

The leave dialog offers Save and Leave, Discard Changes and Keep Editing. Save failures keep the dialog open and display the error. Closing the dialog keeps the editor open. Reload and tab close retain the browser's native dirty-state warning. Clean sessions do not warn.

The pricing engine, model, camera, bottom controls, cart configuration snapshots and order data were not changed. There is currently one supported template; unsupported template entry and session/template mismatches are rejected before loading a workspace.

Verification is covered by `workspace-session.test.cjs`, `workspace-customer-scope.test.cjs` and `workspace-entry-browser.test.cjs`, alongside the existing studio tests. Browser evidence is in `artifacts/session-review`. Desktop and mobile default tray screenshots are compared byte-for-byte with the approved toolbar-review captures.

| Requested scenario | Verification |
| --- | --- |
| Template Customize starts defaults | Browser entry asserts the complete default configuration and calculated price. |
| Changes survive refresh | Browser and repository tests compare the complete working configuration. |
| Saving and exiting does not contaminate new entry | Browser saves Design A, exits, clicks Customize and compares defaults. |
| Saved Designs restores Design A | Browser follows Continue Design and compares name, selections, accessories, size and quantity. |
| Save updates the same record | Browser checks the stable ID and unchanged record count. |
| Save as New makes a separate record | Browser checks the new ID, increased count and unchanged original. |
| Discard preserves the saved version | Browser checks saved configurations and removal of only the discarded session. |
| Resume draft restores the correct session | Browser compares both session ID and full unfinished configuration. |
| Template isolation | Repository test rejects unsupported templates and mismatched design/session IDs. Only one template is available. |
| Unrelated saved designs and cart snapshots stay intact | Browser compares complete records and serialized cart data before and after. |

Additional checks cover simulated save failure, native reload warnings, canceled leave dialogs, missing saved IDs, customer isolation, legacy draft migration and responsive new/edit layouts.
