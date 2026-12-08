-- Komponen gaji per sales. Jalankan SEKALI setelah 05.
ALTER TABLE users ADD COLUMN IF NOT EXISTS operational_daily_rate decimal(15,2) NOT NULL DEFAULT 0;
ALTER TABLE users ADD COLUMN IF NOT EXISTS monthly_bonus decimal(15,2) NOT NULL DEFAULT 0;
ALTER TABLE users ADD COLUMN IF NOT EXISTS bpjs_kesehatan decimal(15,2) NOT NULL DEFAULT 0;
ALTER TABLE users ADD COLUMN IF NOT EXISTS bpjs_ketenagakerjaan decimal(15,2) NOT NULL DEFAULT 0;
ALTER TABLE payrolls ADD COLUMN IF NOT EXISTS operational_allowance decimal(15,2) NOT NULL DEFAULT 0;
ALTER TABLE payrolls ADD COLUMN IF NOT EXISTS bonus decimal(15,2) NOT NULL DEFAULT 0;
ALTER TABLE payrolls ADD COLUMN IF NOT EXISTS absent_days integer NOT NULL DEFAULT 0;
ALTER TABLE payrolls ADD COLUMN IF NOT EXISTS absent_rate decimal(15,2) NOT NULL DEFAULT 0;
ALTER TABLE payrolls ADD COLUMN IF NOT EXISTS bpjs_kesehatan decimal(15,2) NOT NULL DEFAULT 0;
ALTER TABLE payrolls ADD COLUMN IF NOT EXISTS bpjs_ketenagakerjaan decimal(15,2) NOT NULL DEFAULT 0;
INSERT INTO migrations (migration, batch) SELECT '2026_12_08_140000_add_salary_components', 1 WHERE NOT EXISTS (SELECT 1 FROM migrations WHERE migration = '2026_12_08_140000_add_salary_components');
