# supabase/

SQL setara migration + seeder Laravel. Jalankan di Supabase Dashboard -> SQL Editor, urut, sekali saja, DB kosong.

1. `01_schema.sql` : tabel, index, FK, tabel `migrations`, RLS semua tabel.
2. `02_seed.sql`   : role, user (password `password`), lokasi kantor contoh, setting.

Tambah tabel baru nanti: ulang loop RLS di akhir `01_schema.sql`.
Alternatif tanpa SQL Editor: `php artisan migrate --force && php artisan db:seed --force` (Session pooler 5432).
