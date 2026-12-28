-- Jalankan SEKALI di SQL Editor SEBELUM deploy.
BEGIN;
CREATE TABLE IF NOT EXISTS quizzes (
  id bigserial PRIMARY KEY, title varchar(150) NOT NULL, questions text NOT NULL,
  created_at timestamp(0) NULL, updated_at timestamp(0) NULL
);
CREATE TABLE IF NOT EXISTS quiz_user (
  id bigserial PRIMARY KEY,
  quiz_id bigint NOT NULL REFERENCES quizzes (id) ON DELETE CASCADE,
  user_id bigint NOT NULL REFERENCES users (id) ON DELETE CASCADE,
  score smallint NULL, created_at timestamp(0) NULL, updated_at timestamp(0) NULL,
  UNIQUE (quiz_id, user_id)
);
ALTER TABLE quizzes ENABLE ROW LEVEL SECURITY;
ALTER TABLE quiz_user ENABLE ROW LEVEL SECURITY;
INSERT INTO migrations (migration, batch) SELECT '2026_12_28_100000_create_quizzes_table', 1 WHERE NOT EXISTS (SELECT 1 FROM migrations WHERE migration = '2026_12_28_100000_create_quizzes_table');
COMMIT;
