-- 16_pengumuman.sql : pengumuman untuk sales. Jalankan SEKALI di Supabase SQL Editor SEBELUM deploy.
BEGIN;

CREATE TABLE IF NOT EXISTS announcements (
  id bigserial PRIMARY KEY,
  title varchar(150) NOT NULL,
  body text NOT NULL,
  file_path varchar(255) NULL,
  file_name varchar(255) NULL,
  is_active boolean NOT NULL DEFAULT true,
  created_by bigint NULL REFERENCES users (id) ON DELETE SET NULL,
  created_at timestamp(0) NULL,
  updated_at timestamp(0) NULL
);
ALTER TABLE announcements ENABLE ROW LEVEL SECURITY;

INSERT INTO migrations (migration, batch) SELECT '2026_12_23_100000_create_announcements_table', 1 WHERE NOT EXISTS (SELECT 1 FROM migrations WHERE migration = '2026_12_23_100000_create_announcements_table');
COMMIT;
