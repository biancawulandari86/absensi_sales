-- 13_wilayah.sql : kolom wilayah (provinsi, kab/kota, kecamatan) di customers.
-- Setara migration 2026_12_10_150100_add_region_to_customers. Jalankan SEKALI di Supabase SQL Editor, SESUDAH 12.
-- Data wilayah TIDAK di database: file JSON permanen di project (database/data/wilayah), jadi tidak ada tabel regions.
BEGIN;

ALTER TABLE customers
  ADD COLUMN province_code varchar(13) NULL,
  ADD COLUMN province varchar(150) NULL,
  ADD COLUMN regency_code varchar(13) NULL,
  ADD COLUMN regency varchar(150) NULL,
  ADD COLUMN district_code varchar(13) NULL,
  ADD COLUMN district varchar(150) NULL;

INSERT INTO migrations (migration, batch) SELECT '2026_12_10_150100_add_region_to_customers', 1 WHERE NOT EXISTS (SELECT 1 FROM migrations WHERE migration = '2026_12_10_150100_add_region_to_customers');

COMMIT;
