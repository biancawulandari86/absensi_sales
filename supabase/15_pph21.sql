-- PPh 21 per user (diisi manual). Jalankan SEKALI sebelum deploy.
ALTER TABLE users ADD COLUMN IF NOT EXISTS pph21 decimal(15,2) NOT NULL DEFAULT 0;
ALTER TABLE payrolls ADD COLUMN IF NOT EXISTS pph21 decimal(15,2) NOT NULL DEFAULT 0;
INSERT INTO migrations (migration, batch) SELECT '2026_12_14_100000_add_pph21', 1 WHERE NOT EXISTS (SELECT 1 FROM migrations WHERE migration = '2026_12_14_100000_add_pph21');
