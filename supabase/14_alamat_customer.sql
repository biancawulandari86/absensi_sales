-- 14_alamat_customer.sql : alamat tambahan customer + alamat yang dikunjungi.
-- Setara migration 2026_12_10_160000_create_customer_addresses. Jalankan SEKALI di Supabase SQL Editor, SESUDAH 13.
BEGIN;

CREATE TABLE customer_addresses (
  id bigserial PRIMARY KEY,
  customer_id bigint NOT NULL,
  label varchar(100) NOT NULL,
  address text NULL,
  province_code varchar(13) NULL,
  province varchar(150) NULL,
  regency_code varchar(13) NULL,
  regency varchar(150) NULL,
  district_code varchar(13) NULL,
  district varchar(150) NULL,
  latitude numeric(10,7) NULL,
  longitude numeric(10,7) NULL,
  notes text NULL,
  is_active boolean NOT NULL DEFAULT true,
  created_at timestamp(0) NULL,
  updated_at timestamp(0) NULL,
  CONSTRAINT customer_addresses_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE
);
CREATE INDEX customer_addresses_customer_id_index ON customer_addresses (customer_id);

ALTER TABLE visits ADD COLUMN customer_address_id bigint NULL;
ALTER TABLE visits ADD CONSTRAINT visits_customer_address_id_foreign
  FOREIGN KEY (customer_address_id) REFERENCES customer_addresses (id) ON DELETE SET NULL;

-- RLS seperti tabel lain (akses lewat service role Laravel)
ALTER TABLE customer_addresses ENABLE ROW LEVEL SECURITY;

INSERT INTO migrations (migration, batch) SELECT '2026_12_10_160000_create_customer_addresses', 1 WHERE NOT EXISTS (SELECT 1 FROM migrations WHERE migration = '2026_12_10_160000_create_customer_addresses');

COMMIT;
