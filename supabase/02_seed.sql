-- 02_seed.sql — setara db:seed. Jalankan SEKALI SETELAH 01_schema.sql.
-- Password semua user seed: password  (GANTI setelah login!)

BEGIN;

CREATE EXTENSION IF NOT EXISTS pgcrypto WITH SCHEMA extensions;

INSERT INTO roles (name, display_name, description, created_at, updated_at) VALUES
  ('admin',    'Administrator', 'Akses penuh ke semua fitur sistem', now(), now()),
  ('atasan',   'Atasan',        'Approve izin tim, lihat kunjungan dan laporan tim', now(), now()),
  ('karyawan', 'Karyawan',      'Check-in/out, kunjungan customer, ajukan izin', now(), now());

-- $2a$ -> $2y$ supaya lolos Hash::check Laravel
INSERT INTO users (name, email, password, role_id, employee_id, phone, position, base_salary, created_at, updated_at)
SELECT 'Administrator', 'admin@example.com',
  replace(extensions.crypt('password', extensions.gen_salt('bf', 12)), '$2a$', '$2y$'),
  (SELECT id FROM roles WHERE name='admin'), 'EMP001', '081234567890', 'System Administrator', 15000000, now(), now();

INSERT INTO users (name, email, password, role_id, employee_id, phone, position, base_salary, created_at, updated_at)
SELECT 'Atasan Satu', 'atasan@example.com',
  replace(extensions.crypt('password', extensions.gen_salt('bf', 12)), '$2a$', '$2y$'),
  (SELECT id FROM roles WHERE name='atasan'), 'EMP002', '081234567891', 'Team Leader', 10000000, now(), now();

INSERT INTO users (name, email, password, role_id, employee_id, phone, position, base_salary, supervisor_id, created_at, updated_at)
SELECT 'Karyawan Satu', 'karyawan@example.com',
  replace(extensions.crypt('password', extensions.gen_salt('bf', 12)), '$2a$', '$2y$'),
  (SELECT id FROM roles WHERE name='karyawan'), 'EMP003', '081234567892', 'Staff', 5000000,
  (SELECT id FROM users WHERE employee_id='EMP002'), now(), now();

INSERT INTO users (name, email, password, role_id, employee_id, phone, position, base_salary, supervisor_id, created_at, updated_at)
SELECT 'Karyawan Dua', 'karyawan2@example.com',
  replace(extensions.crypt('password', extensions.gen_salt('bf', 12)), '$2a$', '$2y$'),
  (SELECT id FROM roles WHERE name='karyawan'), 'EMP004', '081234567893', 'Staff', 5000000,
  (SELECT id FROM users WHERE employee_id='EMP002'), now(), now();

-- lokasi contoh Jakarta. GANTI ke koordinat kantor asli (Admin > Office Locations).
INSERT INTO office_locations (name, latitude, longitude, radius, is_active, created_at, updated_at)
VALUES ('Head Office', -6.20000000, 106.81666600, 100, true, now(), now());

INSERT INTO settings (key, value, type, description, created_at, updated_at) VALUES
  ('face_recognition_enabled', 'true', 'boolean', 'Aktifkan pengenalan wajah untuk absensi', now(), now()),
  ('face_recognition_threshold', '70', 'integer', 'Skor minimum pengenalan wajah (0-100)', now(), now()),
  ('company_name', 'PT. Absensi Modern Indonesia', 'string', 'Nama perusahaan', now(), now()),
  ('company_address', 'Jl. Sudirman No. 123, Jakarta', 'string', 'Alamat perusahaan', now(), now());

COMMIT;
