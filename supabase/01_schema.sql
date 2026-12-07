-- 01_schema.sql — setara 12 migration Laravel. Jalankan SEKALI di Supabase SQL Editor.
-- DB harus kosong. Kalau pernah gagal setengah jalan: drop schema public cascade; create schema public;

BEGIN;

-- users
CREATE TABLE users (
  id bigserial PRIMARY KEY,
  role_id bigint NULL,
  name varchar(255) NOT NULL,
  email varchar(255) NOT NULL,
  phone varchar(255) NULL,
  employee_id varchar(255) NULL,
  base_salary decimal(15,2) NOT NULL DEFAULT 0,
  position varchar(255) NULL,
  supervisor_id bigint NULL,
  email_verified_at timestamp(0) NULL,
  password varchar(255) NOT NULL,
  remember_token varchar(100) NULL,
  created_at timestamp(0) NULL,
  updated_at timestamp(0) NULL,
  CONSTRAINT users_email_unique UNIQUE (email),
  CONSTRAINT users_employee_id_unique UNIQUE (employee_id)
);

CREATE TABLE password_reset_tokens (
  email varchar(255) PRIMARY KEY,
  token varchar(255) NOT NULL,
  created_at timestamp(0) NULL
);

CREATE TABLE sessions (
  id varchar(255) PRIMARY KEY,
  user_id bigint NULL,
  ip_address varchar(45) NULL,
  user_agent text NULL,
  payload text NOT NULL,
  last_activity integer NOT NULL
);
CREATE INDEX sessions_user_id_index ON sessions (user_id);
CREATE INDEX sessions_last_activity_index ON sessions (last_activity);

-- cache
CREATE TABLE cache (
  key varchar(255) PRIMARY KEY,
  value text NOT NULL,
  expiration integer NOT NULL
);
CREATE TABLE cache_locks (
  key varchar(255) PRIMARY KEY,
  owner varchar(255) NOT NULL,
  expiration integer NOT NULL
);

-- jobs
CREATE TABLE jobs (
  id bigserial PRIMARY KEY,
  queue varchar(255) NOT NULL,
  payload text NOT NULL,
  attempts smallint NOT NULL,
  reserved_at integer NULL,
  available_at integer NOT NULL,
  created_at integer NOT NULL
);
CREATE INDEX jobs_queue_index ON jobs (queue);

CREATE TABLE job_batches (
  id varchar(255) PRIMARY KEY,
  name varchar(255) NOT NULL,
  total_jobs integer NOT NULL,
  pending_jobs integer NOT NULL,
  failed_jobs integer NOT NULL,
  failed_job_ids text NOT NULL,
  options text NULL,
  cancelled_at integer NULL,
  created_at integer NOT NULL,
  finished_at integer NULL
);

CREATE TABLE failed_jobs (
  id bigserial PRIMARY KEY,
  uuid varchar(255) NOT NULL,
  connection text NOT NULL,
  queue text NOT NULL,
  payload text NOT NULL,
  exception text NOT NULL,
  failed_at timestamp(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT failed_jobs_uuid_unique UNIQUE (uuid)
);

-- roles
CREATE TABLE roles (
  id bigserial PRIMARY KEY,
  name varchar(255) NOT NULL,
  display_name varchar(255) NULL,
  description text NULL,
  created_at timestamp(0) NULL,
  updated_at timestamp(0) NULL,
  CONSTRAINT roles_name_unique UNIQUE (name)
);

-- FK users -> roles, users -> users
ALTER TABLE users
  ADD CONSTRAINT users_role_id_foreign FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE SET NULL,
  ADD CONSTRAINT users_supervisor_id_foreign FOREIGN KEY (supervisor_id) REFERENCES users (id) ON DELETE SET NULL;

-- office_locations
CREATE TABLE office_locations (
  id bigserial PRIMARY KEY,
  name varchar(255) NOT NULL,
  latitude decimal(10,8) NOT NULL,
  longitude decimal(11,8) NOT NULL,
  radius integer NOT NULL DEFAULT 100,
  is_active boolean NOT NULL DEFAULT true,
  created_at timestamp(0) NULL,
  updated_at timestamp(0) NULL
);

-- attendances (tanpa qr_token)
CREATE TABLE attendances (
  id bigserial PRIMARY KEY,
  user_id bigint NOT NULL,
  date date NOT NULL,
  check_in time(0) NULL,
  check_in_latitude decimal(10,8) NULL,
  check_in_longitude decimal(11,8) NULL,
  check_in_photo varchar(255) NULL,
  check_in_face_score decimal(5,2) NULL,
  check_in_address varchar(255) NULL,
  check_out time(0) NULL,
  check_out_latitude decimal(10,8) NULL,
  check_out_longitude decimal(11,8) NULL,
  check_out_photo varchar(255) NULL,
  check_out_face_score decimal(5,2) NULL,
  check_out_address varchar(255) NULL,
  status varchar(255) NOT NULL DEFAULT 'pending',
  notes text NULL,
  work_duration integer NULL,
  late_duration integer NULL,
  early_leave_duration integer NULL,
  created_at timestamp(0) NULL,
  updated_at timestamp(0) NULL,
  CONSTRAINT attendances_user_id_foreign FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT attendances_status_check CHECK (status IN ('valid','invalid','pending'))
);
CREATE INDEX attendances_user_id_date_index ON attendances (user_id, date);
CREATE INDEX attendances_date_index ON attendances (date);

-- overtimes
CREATE TABLE overtimes (
  id bigserial PRIMARY KEY,
  user_id bigint NOT NULL,
  date date NOT NULL,
  start_time time(0) NOT NULL,
  end_time time(0) NOT NULL,
  duration integer NULL,
  reason text NOT NULL,
  status varchar(255) NOT NULL DEFAULT 'pending',
  approved_by bigint NULL,
  approved_at timestamp(0) NULL,
  notes text NULL,
  created_at timestamp(0) NULL,
  updated_at timestamp(0) NULL,
  CONSTRAINT overtimes_user_id_foreign FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT overtimes_approved_by_foreign FOREIGN KEY (approved_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT overtimes_status_check CHECK (status IN ('pending','approved','rejected'))
);
CREATE INDEX overtimes_user_id_date_index ON overtimes (user_id, date);
CREATE INDEX overtimes_status_index ON overtimes (status);

-- leaves
CREATE TABLE leaves (
  id bigserial PRIMARY KEY,
  user_id bigint NOT NULL,
  start_date date NOT NULL,
  end_date date NOT NULL,
  days integer NOT NULL,
  type varchar(255) NOT NULL DEFAULT 'annual',
  reason text NOT NULL,
  attachment varchar(255) NULL,
  status varchar(255) NOT NULL DEFAULT 'pending',
  approved_by bigint NULL,
  approved_at timestamp(0) NULL,
  notes text NULL,
  created_at timestamp(0) NULL,
  updated_at timestamp(0) NULL,
  CONSTRAINT leaves_user_id_foreign FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT leaves_approved_by_foreign FOREIGN KEY (approved_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT leaves_type_check CHECK (type IN ('sick','annual','unpaid','other')),
  CONSTRAINT leaves_status_check CHECK (status IN ('pending','approved','rejected'))
);
CREATE INDEX leaves_user_id_start_date_index ON leaves (user_id, start_date);
CREATE INDEX leaves_status_index ON leaves (status);

-- payrolls
CREATE TABLE payrolls (
  id bigserial PRIMARY KEY,
  user_id bigint NOT NULL,
  period varchar(255) NOT NULL,
  base_salary decimal(15,2) NOT NULL,
  attendance_days integer NOT NULL DEFAULT 0,
  total_work_days integer NOT NULL DEFAULT 0,
  late_penalty decimal(15,2) NOT NULL DEFAULT 0,
  early_leave_penalty decimal(15,2) NOT NULL DEFAULT 0,
  overtime_bonus decimal(15,2) NOT NULL DEFAULT 0,
  leave_deduction decimal(15,2) NOT NULL DEFAULT 0,
  total_salary decimal(15,2) NOT NULL,
  generated_at timestamp(0) NULL,
  generated_by bigint NULL,
  created_at timestamp(0) NULL,
  updated_at timestamp(0) NULL,
  CONSTRAINT payrolls_user_id_foreign FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT payrolls_generated_by_foreign FOREIGN KEY (generated_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT payrolls_user_id_period_unique UNIQUE (user_id, period)
);
CREATE INDEX payrolls_user_id_period_index ON payrolls (user_id, period);

-- settings
CREATE TABLE settings (
  id bigserial PRIMARY KEY,
  key varchar(255) NOT NULL,
  value text NULL,
  type varchar(255) NOT NULL DEFAULT 'string',
  description text NULL,
  created_at timestamp(0) NULL,
  updated_at timestamp(0) NULL,
  CONSTRAINT settings_key_unique UNIQUE (key)
);

-- audit_logs
CREATE TABLE audit_logs (
  id bigserial PRIMARY KEY,
  user_id bigint NULL,
  action varchar(255) NOT NULL,
  model varchar(255) NULL,
  model_id bigint NULL,
  old_values json NULL,
  new_values json NULL,
  ip_address varchar(45) NULL,
  user_agent text NULL,
  created_at timestamp(0) NULL,
  updated_at timestamp(0) NULL,
  CONSTRAINT audit_logs_user_id_foreign FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
);
CREATE INDEX audit_logs_user_id_created_at_index ON audit_logs (user_id, created_at);
CREATE INDEX audit_logs_action_index ON audit_logs (action);
CREATE INDEX audit_logs_model_model_id_index ON audit_logs (model, model_id);

-- tabel migrations Laravel: supaya `php artisan migrate` nanti tidak bikin ulang tabel
CREATE TABLE migrations (
  id serial PRIMARY KEY,
  migration varchar(255) NOT NULL,
  batch integer NOT NULL
);
INSERT INTO migrations (migration, batch) VALUES
  ('0001_01_01_000000_create_users_table', 1),
  ('0001_01_01_000001_create_cache_table', 1),
  ('0001_01_01_000002_create_jobs_table', 1),
  ('2025_11_21_083753_create_roles_table', 1),
  ('2025_11_21_083823_add_role_id_to_users_table', 1),
  ('2025_11_21_083824_create_office_locations_table', 1),
  ('2025_11_21_083826_create_attendances_table', 1),
  ('2025_11_21_083826_create_overtimes_table', 1),
  ('2025_11_21_083832_create_leaves_table', 1),
  ('2025_11_21_083833_create_payrolls_table', 1),
  ('2025_11_21_083834_create_settings_table', 1),
  ('2025_11_21_083835_create_audit_logs_table', 1);

-- RLS semua tabel public (cegah akses via anon key). Role postgres tetap bypass.
DO $$
DECLARE r record;
BEGIN
  FOR r IN SELECT tablename FROM pg_tables WHERE schemaname = 'public' LOOP
    EXECUTE format('ALTER TABLE public.%I ENABLE ROW LEVEL SECURITY', r.tablename);
  END LOOP;
END $$;

COMMIT;
