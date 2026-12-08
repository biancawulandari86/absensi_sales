-- 11_bbm.sql : klaim BBM + master kendaraan. Setara migration 2026_12_10_100000_create_fuel_tables.
-- Jalankan SEKALI di Supabase SQL Editor, SESUDAH 10.
BEGIN;

CREATE TABLE vehicles (
  id bigserial PRIMARY KEY,
  plate varchar(20) NOT NULL,
  name varchar(100) NOT NULL,
  fuel_type varchar(20) NOT NULL DEFAULT 'pertalite',
  km_per_liter numeric(5,2) NOT NULL,
  user_id bigint NULL,
  is_active boolean NOT NULL DEFAULT true,
  notes text NULL,
  created_at timestamp(0) NULL,
  updated_at timestamp(0) NULL,
  CONSTRAINT vehicles_plate_unique UNIQUE (plate),
  CONSTRAINT vehicles_user_id_foreign FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
);

CREATE TABLE fuel_claims (
  id bigserial PRIMARY KEY,
  user_id bigint NOT NULL,
  vehicle_id bigint NOT NULL,
  claim_date date NOT NULL,
  fuel_type varchar(20) NOT NULL,
  liters numeric(8,2) NOT NULL,
  price_per_liter numeric(10,2) NULL,
  total_amount numeric(12,2) NOT NULL,
  odometer_km integer NOT NULL,
  full_tank boolean NOT NULL DEFAULT true,
  receipt_photo varchar(255) NOT NULL,
  notes text NULL,
  status varchar(20) NOT NULL DEFAULT 'pending',   -- pending, approved, rejected
  reviewed_by bigint NULL,
  reviewed_at timestamp(0) NULL,
  review_note text NULL,
  created_at timestamp(0) NULL,
  updated_at timestamp(0) NULL,
  CONSTRAINT fuel_claims_user_id_foreign FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fuel_claims_vehicle_id_foreign FOREIGN KEY (vehicle_id) REFERENCES vehicles (id) ON DELETE RESTRICT,
  CONSTRAINT fuel_claims_reviewed_by_foreign FOREIGN KEY (reviewed_by) REFERENCES users (id) ON DELETE SET NULL
);
CREATE INDEX fuel_claims_vehicle_id_claim_date_index ON fuel_claims (vehicle_id, claim_date);
CREATE INDEX fuel_claims_user_id_status_index ON fuel_claims (user_id, status);

INSERT INTO migrations (migration, batch) SELECT '2026_12_10_100000_create_fuel_tables', 1 WHERE NOT EXISTS (SELECT 1 FROM migrations WHERE migration = '2026_12_10_100000_create_fuel_tables');

ALTER TABLE vehicles ENABLE ROW LEVEL SECURITY;
ALTER TABLE fuel_claims ENABLE ROW LEVEL SECURITY;

COMMIT;
