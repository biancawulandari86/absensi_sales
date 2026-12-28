-- Jalankan SETELAH 19_kuis.sql, SEBELUM deploy.
ALTER TABLE quizzes ADD COLUMN IF NOT EXISTS starts_on date NULL, ADD COLUMN IF NOT EXISTS ends_on date NULL;
ALTER TABLE quiz_user ADD COLUMN IF NOT EXISTS answers text NULL;
INSERT INTO migrations (migration, batch) SELECT '2026_12_28_200000_add_period_answers_to_quizzes', 1 WHERE NOT EXISTS (SELECT 1 FROM migrations WHERE migration = '2026_12_28_200000_add_period_answers_to_quizzes');
