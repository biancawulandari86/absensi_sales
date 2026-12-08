-- 04_payroll_per_user.sql : setara migration 2026_12_08_100000_add_payroll_rates_to_users
-- Jalankan SEKALI di Supabase SQL Editor, SESUDAH 03_sales.sql.
-- Isi: tarif lembur + potongan cuti pindah dari settings global ke kolom per-user;
--      setting jam kerja + denda telat dihapus (jam kerja sales fleksibel).

BEGIN;

ALTER TABLE users
  ADD COLUMN overtime_rate_per_hour decimal(15,2) NOT NULL DEFAULT 0,
  ADD COLUMN leave_deduction_per_day decimal(15,2) NOT NULL DEFAULT 0;

-- Salin nilai global lama ke semua user (payroll tidak mendadak 0). Aman bila setting sudah tidak ada.
UPDATE users SET overtime_rate_per_hour = COALESCE((SELECT value::numeric FROM settings WHERE key = 'overtime_rate_per_hour'), 0);
UPDATE users SET leave_deduction_per_day = COALESCE((SELECT value::numeric FROM settings WHERE key = 'leave_deduction_per_day'), 0);

DELETE FROM settings WHERE key IN (
  'work_start_time', 'work_end_time', 'late_tolerance',
  'late_penalty_per_minute', 'overtime_rate_per_hour', 'leave_deduction_per_day'
);

INSERT INTO migrations (migration, batch) VALUES ('2026_12_08_100000_add_payroll_rates_to_users', 3);

COMMIT;
