-- Rentang periode payroll. Jalankan SEKALI setelah 06.
ALTER TABLE payrolls ADD COLUMN IF NOT EXISTS period_start date NULL;
ALTER TABLE payrolls ADD COLUMN IF NOT EXISTS period_end date NULL;
INSERT INTO migrations (migration, batch) SELECT '2026_12_08_160000_add_period_range_to_payrolls', 1 WHERE NOT EXISTS (SELECT 1 FROM migrations WHERE migration = '2026_12_08_160000_add_period_range_to_payrolls');
