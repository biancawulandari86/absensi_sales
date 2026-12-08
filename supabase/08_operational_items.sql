-- Rincian biaya operasional. Jalankan SEKALI setelah 07.
ALTER TABLE users ADD COLUMN IF NOT EXISTS operational_items json NULL;
ALTER TABLE payrolls ADD COLUMN IF NOT EXISTS operational_items json NULL;
INSERT INTO migrations (migration, batch) SELECT '2026_12_08_180000_add_operational_items', 1 WHERE NOT EXISTS (SELECT 1 FROM migrations WHERE migration = '2026_12_08_180000_add_operational_items');
