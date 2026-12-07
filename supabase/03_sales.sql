-- 03_sales.sql : pivot absensi SALES (setara migration 2026_12_07_150000_create_sales_tables)
-- Jalankan SEKALI di Supabase SQL Editor, SESUDAH 01_schema.sql + 02_seed.sql (DB lama yang sudah jalan juga aman).
-- Isi: hapus office_locations, kolom baru attendances, tabel customers + visits, setting visit_radius, RLS.

BEGIN;

-- 1. Lokasi kantor dihapus
DROP TABLE IF EXISTS office_locations;
DELETE FROM settings WHERE key = 'gps_radius';

-- 2. attendances: akurasi GPS + hash foto
ALTER TABLE attendances
  ADD COLUMN check_in_accuracy decimal(8,2) NULL,
  ADD COLUMN check_out_accuracy decimal(8,2) NULL,
  ADD COLUMN check_in_photo_hash varchar(64) NULL,
  ADD COLUMN check_out_photo_hash varchar(64) NULL;

-- 3. customers
CREATE TABLE customers (
  id bigserial PRIMARY KEY,
  user_id bigint NULL,
  name varchar(255) NOT NULL,
  company varchar(255) NULL,
  pic_name varchar(255) NULL,
  phone varchar(50) NULL,
  address text NULL,
  latitude decimal(10,8) NULL,
  longitude decimal(11,8) NULL,
  notes text NULL,
  is_active boolean NOT NULL DEFAULT true,
  created_at timestamp(0) NULL,
  updated_at timestamp(0) NULL,
  CONSTRAINT customers_user_id_foreign FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
);
CREATE INDEX customers_user_id_index ON customers (user_id);
CREATE INDEX customers_name_index ON customers (name);

-- 4. visits
CREATE TABLE visits (
  id bigserial PRIMARY KEY,
  user_id bigint NOT NULL,
  customer_id bigint NOT NULL,
  attendance_id bigint NULL,
  visit_date date NOT NULL,
  purpose varchar(30) NOT NULL DEFAULT 'visit',
  status varchar(20) NOT NULL DEFAULT 'ongoing',

  check_in_at timestamp(0) NOT NULL,
  check_in_latitude decimal(10,8) NOT NULL,
  check_in_longitude decimal(11,8) NOT NULL,
  check_in_accuracy decimal(8,2) NULL,
  check_in_address text NULL,
  check_in_photo varchar(255) NULL,
  check_in_photo_hash varchar(64) NULL,
  check_in_distance integer NULL,

  check_out_at timestamp(0) NULL,
  check_out_latitude decimal(10,8) NULL,
  check_out_longitude decimal(11,8) NULL,
  check_out_accuracy decimal(8,2) NULL,
  check_out_address text NULL,
  check_out_photo varchar(255) NULL,
  check_out_photo_hash varchar(64) NULL,
  check_out_distance integer NULL,

  duration_minutes integer NULL,
  is_off_location boolean NOT NULL DEFAULT false,
  notes text NULL,
  created_at timestamp(0) NULL,
  updated_at timestamp(0) NULL,
  CONSTRAINT visits_user_id_foreign FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT visits_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE RESTRICT,
  CONSTRAINT visits_attendance_id_foreign FOREIGN KEY (attendance_id) REFERENCES attendances (id) ON DELETE SET NULL
);
CREATE INDEX visits_user_id_visit_date_index ON visits (user_id, visit_date);
CREATE INDEX visits_customer_id_index ON visits (customer_id);
CREATE INDEX visits_visit_date_index ON visits (visit_date);

-- 5. Setting radius kunjungan (meter). Hanya penanda "di luar lokasi", tidak menolak kunjungan.
INSERT INTO settings (key, value, type, description, created_at, updated_at)
VALUES ('visit_radius', '300', 'integer', 'Radius (meter) dari titik customer; di luar itu kunjungan ditandai off-location', now(), now())
ON CONFLICT (key) DO NOTHING;

-- 6. Sinkron tabel migrations
INSERT INTO migrations (migration, batch) VALUES ('2026_12_07_150000_create_sales_tables', 2);

-- 7. RLS untuk tabel baru (aplikasi konek sebagai postgres, bypass RLS)
ALTER TABLE customers ENABLE ROW LEVEL SECURITY;
ALTER TABLE visits ENABLE ROW LEVEL SECURITY;

COMMIT;
