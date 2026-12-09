-- 12_absensi_lupa_checkout.sql : absensi lupa check-out kerja (isi manual: jam pulang + alasan).
-- Setara migration 2026_12_10_140000_add_close_type_to_attendances. Jalankan SEKALI di Supabase SQL Editor, SESUDAH 11.
BEGIN;

ALTER TABLE attendances ADD COLUMN close_type varchar(10) NULL;     -- NULL normal, 'manual'
ALTER TABLE attendances ADD COLUMN close_reason varchar(500) NULL;

INSERT INTO migrations (migration, batch) SELECT '2026_12_10_140000_add_close_type_to_attendances', 1 WHERE NOT EXISTS (SELECT 1 FROM migrations WHERE migration = '2026_12_10_140000_add_close_type_to_attendances');

COMMIT;
