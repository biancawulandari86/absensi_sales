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
- `13_wilayah.sql`: kolom wilayah (`province_code`, `province`, `regency_code`, `regency`, `district_code`, `district`) di `customers`. Jalankan sekali setelah 12. Data wilayah = file JSON di `database/data/wilayah` (bukan SQL).
- `14_alamat_customer.sql`: tabel `customer_addresses` (alamat tambahan customer) + kolom `visits.customer_address_id`. Jalankan sekali setelah 13.

## 17_username.sql (2026-12-24)
Login pakai username. Jalankan SEBELUM deploy. Aman diulang.

## 18_email_opsional.sql (2026-12-24)
Email user boleh kosong. Jalankan setelah 17, sebelum deploy. Aman diulang.
