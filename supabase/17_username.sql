-- 17_username.sql — login pakai username. Jalankan SEBELUM deploy. Aman diulang.
-- Username awal = bagian email sebelum "@" (huruf kecil). Kembar / terlalu pendek = ditambah _id.
BEGIN;

ALTER TABLE users ADD COLUMN IF NOT EXISTS username varchar(50);

WITH base AS (
  SELECT id, username,
    left(regexp_replace(lower(split_part(email, '@', 1)), '[^a-z0-9._-]', '', 'g'), 40) AS b
  FROM users
), ranked AS (
  SELECT id, username, b, row_number() OVER (PARTITION BY b ORDER BY id) AS n FROM base
)
UPDATE users u SET username = CASE
    WHEN length(r.b) < 3 OR r.n > 1 OR EXISTS (SELECT 1 FROM users x WHERE x.username = r.b)
      THEN r.b || '_' || r.id
    ELSE r.b
  END
FROM ranked r
WHERE u.id = r.id AND u.username IS NULL;

CREATE UNIQUE INDEX IF NOT EXISTS users_username_unique ON users (username);

COMMIT;

-- Cek daftar username untuk dibagikan:
SELECT name, email, username FROM users ORDER BY id;
