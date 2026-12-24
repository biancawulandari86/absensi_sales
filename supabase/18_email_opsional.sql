-- 18_email_opsional.sql — email user boleh kosong. Jalankan setelah 17, sebelum deploy. Aman diulang.
ALTER TABLE users ALTER COLUMN email DROP NOT NULL;
