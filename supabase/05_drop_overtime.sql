-- 05_drop_overtime.sql : setara migration 2026_12_08_120000_drop_overtime_rate_from_users
-- Jalankan SEKALI di Supabase SQL Editor, SESUDAH 04_payroll_per_user.sql.
-- Isi: buang kolom tarif lembur per user. Tabel `overtimes` DIBIARKAN (data lama aman).
-- Mau hapus tabelnya juga (tidak bisa dibatalkan): DROP TABLE overtimes;

BEGIN;

ALTER TABLE users DROP COLUMN IF EXISTS overtime_rate_per_hour;

INSERT INTO migrations (migration, batch) VALUES ('2026_12_08_120000_drop_overtime_rate_from_users', 4);

COMMIT;
