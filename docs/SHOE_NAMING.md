# Shoe display names

VELTRA identifies the customization service. Shoe labels describe the type of shoe rather than presenting third-party model names or suggesting that the service manufactures the source models.

| Catalog | Previous display name | Current display name |
| --- | --- | --- |
| Customization template 101 | VELTRA Court | Low-Top Sneaker |
| Customization template 102 | VELTRA Street | High-Top Sneaker |
| Ready-made product 1 | Form One Low | Classic Low-Top Sneaker |
| Ready-made product 2 | Studio High | Classic High-Top Sneaker |
| Ready-made product 3 | Ease Slip | Slip-On Sneaker |
| Inactive product 4 | Placeholder name 4 | High-Top Sneaker 02 |
| Inactive product 5 | Placeholder name 5 | Low-Top Sneaker 02 |
| Inactive product 6 | Placeholder name 6 | Slip-On Sneaker 02 |

The service navigation reads **Customize & Shop**, shortened to **Customize** in mobile navigation. Copy presents template customization and customization of customers' own shoes first, with ready-made shopping available as an option. Routes and functionality remain the same.

`assets/models/studio-catalog.json` drives template labels in the editor, new design defaults, current summaries and new authoritative snapshots. The preparation script retains the new high-top label on regeneration. Legacy display data and product-page placeholders use the same terminology.

Fresh installations receive the ready-made names through `database/schema.sql`. Existing installations use `database/migrations/019_descriptive_shoe_names.sql`. This migration updates only recognized original names with matching IDs and slugs, preserving owner-edited names. It does not change prices, stock, identifiers, URLs or order/saved-design tables. It has been applied to the local application database. No template SQL table is required: the active template catalog is the shared JSON file.

Customer-authored design titles, existing drafts, saved selections and historical submitted snapshots are not renamed. Old slugs and asset filenames intentionally remain stable for compatibility. Earlier migrations and render evidence retain historical terminology.

These are descriptive labels, not a clearance of third-party model, photograph, logo or design rights. No assets or model geometry were replaced by this naming update.

Verification: template selection at seven viewport widths, both-template pricing/configuration checks, exact retained-accent geometry, the full custom/ready-made order workflow, desktop/mobile shop and all three product routes passed. Migration reapplication and owner-edited name preservation passed; modified entry/navigation PHP files passed syntax checks. The separate product DOM unit suite could not start because `linkedom` is absent and dependency installation was denied by the environment. Browser product and checkout coverage passed. Current screenshots are under `artifacts/catalog-names/` and `artifacts/template-review/`.
