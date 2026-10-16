-- Current catalog only; never rewrite saved design or order snapshots.
UPDATE shoe_templates SET base_price=2400.00,
 preview_path='assets/models/white-court-pair-preview.png'
 WHERE id=101 AND slug='white-court';
