-- 10_visit_lupa_checkout.sql : kunjungan lupa check-out (tutup manual / otomatis).
-- Setara migration 2026_12_09_140000_add_close_type_to_visits. Jalankan SEKALI di Supabase SQL Editor, SESUDAH 09.
BEGIN;

ALTER TABLE visits ADD COLUMN close_type varchar(10) NULL;   -- NULL normal, 'manual', 'auto'
ALTER TABLE visits ADD COLUMN close_reason text NULL;

INSERT INTO migrations (migration, batch) SELECT '2026_12_09_140000_add_close_type_to_visits', 1 WHERE NOT EXISTS (SELECT 1 FROM migrations WHERE migration = '2026_12_09_140000_add_close_type_to_visits');

COMMIT;
