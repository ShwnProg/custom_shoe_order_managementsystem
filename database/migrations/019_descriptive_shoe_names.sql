-- Current catalog display names only. Preserve slugs, IDs, prices, stock,
-- customer-edited names and all saved/submitted snapshots.
UPDATE products SET name='Classic Low-Top Sneaker',
    description='An easy low-top silhouette with stitched panels and a grounded sole.'
WHERE id=1 AND slug='form-one-low' AND name='Form One Low';
UPDATE products SET name='Classic High-Top Sneaker'
WHERE id=2 AND slug='studio-high' AND name='Studio High';
UPDATE products SET name='Slip-On Sneaker'
WHERE id=3 AND slug='ease-slip' AND name='Ease Slip';
UPDATE products SET name='High-Top Sneaker 02',
    description='An additional high-top style. Product photography and final specifications are pending.'
WHERE id=4 AND slug='placeholder-name-4' AND name='Placeholder name 4';
UPDATE products SET name='Low-Top Sneaker 02'
WHERE id=5 AND slug='placeholder-name-5' AND name='Placeholder name 5';
UPDATE products SET name='Slip-On Sneaker 02'
WHERE id=6 AND slug='placeholder-name-6' AND name='Placeholder name 6';
