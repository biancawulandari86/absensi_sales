# supabase/

SQL setara migration + seeder Laravel. Jalankan di Supabase Dashboard -> SQL Editor, urut, sekali saja, DB kosong.

1. `01_schema.sql` : tabel, index, FK, tabel `migrations`, RLS semua tabel.
2. `02_seed.sql`   : role, user (password `password`), lokasi kantor contoh, setting.
3. `03_sales.sql` : pivot sales (customers, visits).
4. `04_payroll_per_user.sql` : tarif lembur + potongan cuti per user, hapus setting jam kerja/denda telat.
5. `05_drop_overtime.sql` : buang kolom tarif lembur per user (lembur dihapus). Tabel `overtimes` dibiarkan.

Tambah tabel baru nanti: ulang loop RLS di akhir `01_schema.sql`.
Alternatif tanpa SQL Editor: `php artisan migrate --force && php artisan db:seed --force` (Session pooler 5432).

- `06_salary_components.sql`: komponen gaji per sales. Jalankan sekali setelah 05.
- `07_payroll_period.sql`: rentang periode payroll. Jalankan sekali setelah 06.
- `08_operational_items.sql`: rincian biaya operasional. Jalankan sekali setelah 07.
- `09_cuti.sql`: jenis cuti + saldo cuti per sales. Jalankan sekali setelah 08.
- `10_visit_lupa_checkout.sql`: kolom `close_type`, `close_reason` di `visits`. Jalankan sekali setelah 09.
- `11_bbm.sql`: tabel `vehicles` + `fuel_claims` (klaim BBM). Jalankan sekali setelah 10.
- `12_absensi_lupa_checkout.sql`: kolom `close_type`, `close_reason` di `attendances` (lupa check-out kerja). Jalankan sekali setelah 11.
