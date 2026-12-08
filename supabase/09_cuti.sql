-- 09_cuti.sql : menu Cuti (saldo + jenis cuti). Setara migration 2026_12_09_100000_create_leave_types_and_balances.
-- Jalankan SEKALI di Supabase SQL Editor, SESUDAH 08.
BEGIN;

CREATE TABLE leave_types (
  id bigserial PRIMARY KEY,
  name varchar(100) NOT NULL,
  quota_days smallint NULL,                       -- NULL = tanpa batas
  requires_attachment boolean NOT NULL DEFAULT false,
  is_active boolean NOT NULL DEFAULT true,
  created_at timestamp(0) NULL,
  updated_at timestamp(0) NULL
);

CREATE TABLE leave_balances (
  id bigserial PRIMARY KEY,
  user_id bigint NOT NULL,
  leave_type_id bigint NOT NULL,
  year smallint NOT NULL,
  quota_days smallint NOT NULL,
  created_at timestamp(0) NULL,
  updated_at timestamp(0) NULL,
  CONSTRAINT leave_balances_user_id_foreign FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT leave_balances_leave_type_id_foreign FOREIGN KEY (leave_type_id) REFERENCES leave_types (id) ON DELETE CASCADE,
  CONSTRAINT leave_balances_user_type_year_unique UNIQUE (user_id, leave_type_id, year)
);

ALTER TABLE leaves ADD COLUMN leave_type_id bigint NULL;
ALTER TABLE leaves ADD CONSTRAINT leaves_leave_type_id_foreign FOREIGN KEY (leave_type_id) REFERENCES leave_types (id) ON DELETE RESTRICT;

INSERT INTO leave_types (name, quota_days, requires_attachment, is_active, created_at, updated_at) VALUES
  ('Cuti Tahunan', 12, false, true, now(), now()),
  ('Cuti Khusus', NULL, true, true, now(), now());

-- Cuti lama (type annual) jadi Cuti Tahunan
UPDATE leaves SET leave_type_id = (SELECT id FROM leave_types WHERE name = 'Cuti Tahunan' ORDER BY id LIMIT 1) WHERE type = 'annual';

INSERT INTO migrations (migration, batch) SELECT '2026_12_09_100000_create_leave_types_and_balances', 1 WHERE NOT EXISTS (SELECT 1 FROM migrations WHERE migration = '2026_12_09_100000_create_leave_types_and_balances');

ALTER TABLE leave_types ENABLE ROW LEVEL SECURITY;
ALTER TABLE leave_balances ENABLE ROW LEVEL SECURITY;

COMMIT;
