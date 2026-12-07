# HANDOVER — Deploy Absensi Karyawan (Supabase + GitHub + Vercel)

Status: **Fase 3 (perubahan kode) SELESAI di zip `absensikaryawan-vercel-supabase.zip`.** Folder `supabase/` (SQL skema + seed) sudah ditambah dan dites di Postgres 16 lokal. Aplikasi belum dites jalan (tidak ada PHP/Composer di sandbox). Lanjut dari Fase 3.8 di bawah.
Dibuat: 2026-12-07 | Update terakhir: 2026-12-07 (tambah folder `supabase/`) | Sumber: zip `absensikaryawan-main__1_.zip`

---

## 1. Ringkasan project

| Item | Isi |
|---|---|
| Framework | Laravel 12, PHP `^8.2` |
| Frontend | Blade + Alpine.js + Tailwind, build pakai Vite (`npm run build`) |
| DB sekarang | MySQL (`DB_CONNECTION=mysql`) |
| Session / cache / queue | semua `database` |
| Role | admin, atasan, karyawan |
| Fitur | absen selfie + GPS (QR harian akan dihapus, lihat 3.7), cuti, lembur, payroll, laporan PDF/Excel, audit log |
| Paket penting | `barryvdh/laravel-dompdf`, `maatwebsite/excel` (`simple-qrcode` akan dihapus) |
| Sudah ditambah | `vercel.json`, `api/index.php`, disk S3 `supabase`, folder `supabase/` (SQL Editor) |

Akun seeder (default, WAJIB diganti setelah deploy): `admin@example.com`, `atasan@example.com`, `karyawan@example.com`, `karyawan2@example.com` — password `password`.

---

## 2. Hasil audit (hal yang bikin deploy tidak mulus)

1. **Vercel tidak native PHP.** Harus pakai runtime komunitas `vercel-php`. Tidak resmi, ada cold start, extension PHP terbatas.
2. **Filesystem Vercel read-only** (kecuali `/tmp`, sementara & tidak dibagi antar instance).
   - Selfie absen disimpan ke `Storage::disk('public')` → `app/Services/AttendanceService.php` baris ~202.
   - Lampiran cuti disimpan ke disk `public` → `app/Http/Controllers/Karyawan/LeaveController.php` baris 44, 112, 114, 143.
   - Harus pindah ke **Supabase Storage** (S3-compatible).
3. **MySQL → PostgreSQL.** Hasil grep: tidak ada raw SQL khas MySQL (`DATE_FORMAT`, `IFNULL`, dst) → aman. Tetap perlu cek manual: `LIKE` (di Postgres case-sensitive), `where('is_active', 1)` (boolean vs integer).
4. **Fitur QR harian DIHAPUS (keputusan user, 2026-12-07).** Absensi check-in/check-out hanya berdasarkan lokasi device (GPS) + selfie. Alasan teknis: halaman check-in mengisi `qr_token` otomatis lewat hidden input, jadi QR tidak benar-benar di-scan dan tidak menambah keamanan. Dampak: scheduler/cron QR tidak diperlukan lagi. Daftar hapus ada di **Fase 3.7**.
5. **Face recognition masih dummy** (`FaceRecognitionService::verify` return skor random 70–95). Bukan blocker deploy, tapi catat: absensi "terverifikasi wajah" saat ini palsu.
6. **Tabel di Supabase terbuka lewat Data API (PostgREST)** kalau RLS tidak diaktifkan → data gaji/absen bisa dibaca via anon key. Wajib aktifkan RLS (Langkah 7).
7. **Selfie = data pribadi sensitif.** Nama file mudah ditebak (`check_in_{userId}_{time}.jpg`). User pilih bucket **public** (simpel); risiko diterima. Bisa dinaikkan ke private + `temporaryUrl` nanti bila perlu.
8. **Batas Vercel:** body request maks ~4.5 MB (lampiran cuti), timeout fungsi terbatas, PDF/Excel berat.
9. **Risiko extension PHP:** `maatwebsite/excel` (phpspreadsheet) butuh `zip`, `gd`, `xml`; dompdf butuh `mbstring`. Runtime `vercel-php` bisa tidak punya semuanya. Cek saat build pertama.

---

## 3. Arsitektur target

```
Dev lokal  ->  GitHub (repo private)  ->  Vercel (auto-deploy tiap push ke main)
                                              |
                                              +-- PostgreSQL  : Supabase (via Transaction Pooler :6543)
                                              +-- File upload : Supabase Storage (S3)
```

Region: Supabase `ap-southeast-1` (Singapore) ↔ Vercel `sin1`.

---

## 4. Langkah demi langkah

### FASE 0 — Persiapan lokal
- [ ] Ekstrak zip, jalankan sekali lokal: `composer install`, `npm install`, `npm run build` → pastikan build sukses sebelum lanjut.
- [ ] Cek `package.json`: `tailwindcss ^3` dan `@tailwindcss/vite ^4` bercampur. Kalau `npm run build` error, perbaiki dulu.
- [ ] Siapkan akun: GitHub, Supabase, Vercel.
- [ ] Install: git, PHP 8.2+, composer, node 20+.

### FASE 1 — GitHub
1. Pastikan `.env` TIDAK ikut (sudah di `.gitignore`, OK). `public/build` & `vendor` juga di-ignore, memang benar.
2. Perintah:
   ```bash
   cd absensikaryawan-main
   git init
   git add .
   git commit -m "initial commit"
   git branch -M main
   git remote add origin https://github.com/<username>/absensikaryawan.git
   git push -u origin main
   ```
3. Buat repo di GitHub sebagai **Private**.

### FASE 2 — Supabase: buat project & database
1. supabase.com → New project. Region: **Southeast Asia (Singapore)**. Simpan password DB.
2. Ambil connection string: Project → **Connect**.
   - **Transaction pooler (port 6543)** → untuk aplikasi di Vercel.
   - **Session pooler (port 5432)** → untuk menjalankan migrate dari lokal.
   - Format user: `postgres.<project-ref>`, host `aws-0-<region>.pooler.supabase.com`.
   - Jangan pakai host direct `db.<ref>.supabase.co` dari Vercel (IPv6 only).
3. Buat bucket Storage: Storage → New bucket, nama `absensi`. Centang **Public bucket** (keputusan user).
4. Buat S3 access key: Project Settings → Storage → S3 Connection → New access key. Simpan `Access key ID` & `Secret`.

### FASE 3 — Perubahan kode (inti pekerjaan)

**3.1 `config/database.php` — pgsql + pooler**
Pada koneksi `pgsql` tambahkan:
```php
'options' => extension_loaded('pdo_pgsql') ? [
    PDO::ATTR_EMULATE_PREPARES => true, // wajib untuk Supabase Transaction Pooler
] : [],
'sslmode' => env('DB_SSLMODE', 'require'),
```

**3.2 `.env.example` — ganti ke Postgres**
```env
DB_CONNECTION=pgsql
DB_HOST=aws-0-ap-southeast-1.pooler.supabase.com
DB_PORT=6543
DB_DATABASE=postgres
DB_USERNAME=postgres.<project-ref>
DB_PASSWORD=
DB_SSLMODE=require

FILESYSTEM_DISK=supabase
SUPABASE_S3_KEY=
SUPABASE_S3_SECRET=
SUPABASE_S3_REGION=ap-southeast-1
SUPABASE_S3_BUCKET=absensi
SUPABASE_S3_ENDPOINT=https://<project-ref>.supabase.co/storage/v1/s3
SUPABASE_S3_URL=https://<project-ref>.supabase.co/storage/v1/object/public/absensi
```

**3.3 Storage → Supabase (S3)**
- Install: `composer require league/flysystem-aws-s3-v3 "^3.0"`
- Tambah disk di `config/filesystems.php`:
  ```php
  'supabase' => [
      'driver' => 's3',
      'key' => env('SUPABASE_S3_KEY'),
      'secret' => env('SUPABASE_S3_SECRET'),
      'region' => env('SUPABASE_S3_REGION', 'ap-southeast-1'),
      'bucket' => env('SUPABASE_S3_BUCKET'),
      'endpoint' => env('SUPABASE_S3_ENDPOINT'),
      'url' => env('SUPABASE_S3_URL'),
      'use_path_style_endpoint' => true,
      'throw' => true,
  ],
  ```
- Ganti `'public'` → `'supabase'` di:
  - `app/Services/AttendanceService.php` (~202): `Storage::disk('supabase')->put(...)`
  - `app/Http/Controllers/Karyawan/LeaveController.php` baris 44, 112, 114, 143
- Ganti `Storage::url(...)` → `Storage::disk('supabase')->url(...)` (bucket public) di:
  - `app/Models/Leave.php` (baris 57)
  - `resources/views/admin/attendances/show.blade.php` (114, 122)
  - `resources/views/atasan/leaves/show.blade.php` (86)
  - `resources/views/karyawan/leave/edit.blade.php` (85)
  - `resources/views/karyawan/leave/show.blade.php` (101)

**3.4 Kompatibilitas Postgres (cek manual)**
```bash
grep -rnE "'like'|LIKE" app            # ganti ke 'ilike' bila perlu cari tidak sensitif huruf
grep -rnE "is_active', ?(1|0)\b" app   # ganti ke true/false
```
Migration `enum(...)` aman (Laravel buat CHECK constraint di Postgres).

**3.5 Adapter Vercel — file baru**

`api/index.php`
```php
<?php
// Folder tulis di Vercel hanya /tmp
foreach (['app/public','framework/cache/data','framework/sessions','framework/views','logs'] as $dir) {
    @mkdir('/tmp/storage/' . $dir, 0777, true);
}
require __DIR__ . '/../public/index.php';
```

`vercel.json`
```json
{
  "version": 2,
  "regions": ["sin1"],
  "functions": {
    "api/index.php": { "runtime": "vercel-php@0.7.3" }
  },
  "routes": [
    { "src": "/build/(.*)", "dest": "/public/build/$1" },
    { "src": "/(favicon.ico|robots.txt)", "dest": "/public/$1" },
    { "src": "/(.*)", "dest": "/api/index.php" }
  ],
  "buildCommand": "npm run build"
}
```
> Versi `vercel-php` dan PHP yang didukung: cek terbaru di `github.com/vercel-community/php` sebelum commit (pastikan PHP ≥ 8.2).

`.vercelignore` (opsional, kecilkan bundle)
```
tests
node_modules
storage/logs
```

**3.6 Composer di Vercel**
Kalau build gagal karena extension (zip/gd), tambah di `composer.json`:
```json
"config": { "platform-check": false }
```
dan catat fitur Excel/PDF mungkin tidak jalan (lihat Risiko).

**3.7 Hapus fitur QR (absensi hanya GPS + selfie)**

Kerjakan SEBELUM migrate ke Supabase (DB masih kosong, jadi migration asli boleh diedit langsung).

Hapus file:
- `app/Models/QrCode.php`
- `app/Services/QrCodeService.php`
- `app/Http/Controllers/Admin/QrCodeController.php`
- `app/Console/Commands/GenerateDailyQrCode.php`
- `resources/views/admin/qr-code/index.blade.php` (hapus foldernya)
- `config/simple-qrcode.php`
- `database/migrations/2025_11_21_083825_create_qr_codes_table.php`

Edit file:
- `app/Services/AttendanceService.php`
  - hapus `use`/properti/konstruktor `QrCodeService $qrService`
  - hapus blok `// Validate QR Code` (`validateToken`, baris ~50)
  - hapus `'qr_token' => $data['qr_token'],` di `updateOrCreate` (~98)
  - cek `checkOut()`: kalau ada validasi QR, hapus juga
- `app/Http/Controllers/Karyawan/AttendanceController.php`
  - hapus `use QrCodeService`, properti `$qrService` (baris 7, 16)
  - `checkInForm()`: hapus `$qrCode = ...getOrCreateTodayQrCode()` dan `compact('qrCode')` (baris 40–42)
  - validasi `checkIn`: hapus `'qr_token' => 'required|string'` (baris 50)
- `resources/views/karyawan/attendance/check-in.blade.php`: hapus seksi "Scan QR Code" (~baris 27–45) termasuk hidden input `qr_token`
- `resources/views/layouts/sidebar/admin.blade.php`: hapus menu QR Code (~baris 50–54)
- `resources/views/admin/dashboard.blade.php`: hapus link menu QR (~54–58) dan kartu "Generate QR Code" (~218–228)
- `routes/web.php`: hapus 2 route `qr-code.*` (baris 76–78)
- `routes/api.php`: hapus grup `qr` (baris 10–13). File ini juga merujuk controller `Api\QrCodeController` yang tidak ada, dan tidak dimuat di `bootstrap/app.php` → aman dihapus
- `app/Models/Attendance.php`: hapus `'qr_token'` dari `$fillable` (baris 25)
- `database/migrations/2025_11_21_083826_create_attendances_table.php`: hapus `$table->string('qr_token')->nullable();` (baris 36)
- `composer.json` + `composer.lock`: jalankan `composer remove simplesoftwareio/simple-qrcode`
- `README.md` / `INSTALLATION.md`: hapus penyebutan QR (opsional)

Setelah hapus, cek sisa referensi:
```bash
grep -rniE "qr" app routes resources database config composer.json | grep -v "sqrt"
```
Harus kosong. Lalu `php artisan route:list` dan buka halaman check-in untuk tes.

Catatan keamanan setelah QR hilang: validasi hanya GPS dari browser (bisa dipalsukan dengan aplikasi fake GPS) + selfie. Selfie + `audit_logs` tetap jadi bukti. Opsional nanti: simpan `accuracy` GPS dan tolak akurasi buruk.

**3.8 HASIL PEKERJAAN + yang wajib kamu lakukan di lokal**

Sudah dikerjakan di zip `absensikaryawan-vercel-supabase.zip`:
- QR dihapus total (7 file hapus, semua referensi dibuang; `grep -i qr` bersih).
- `config/database.php`: pgsql `sslmode` dari env + `PDO::ATTR_EMULATE_PREPARES => true`.
- `config/filesystems.php`: disk `supabase` (S3, path-style).
- Selfie & lampiran cuti pindah ke disk `supabase` (`AttendanceService`, `Karyawan/LeaveController`, `Leave.php`, 4 view).
- `.env.example` diganti ke pgsql + variabel Supabase + catatan variabel Vercel.
- File baru: `api/index.php`, `vercel.json`, `.vercelignore`.
- `composer.json`: tambah `league/flysystem-aws-s3-v3 ^3.0`, buang `simple-qrcode`, `platform-check: false`.

Perubahan tambahan di luar rencana awal (tolong dicek):
1. **Check-out sekarang juga wajib di dalam radius kantor** (sebelumnya GPS check-out dihitung tapi tidak ditolak). Sesuai keputusan "absen berdasarkan lokasi device". Kalau karyawan boleh check-out dari luar kantor, hapus blok `if (!$gpsValidation['valid'])` di `checkOut()`.
2. **Bug lama diperbaiki:** `admin/attendances/show.blade.php` memakai `selfie_check_in/out`, padahal kolom bernama `check_in_photo/check_out_photo` → selfie tidak pernah tampil. Sudah diganti.

3. **Bug timezone diperbaiki:** `config/app.php` hardcode `'timezone' => 'UTC'` sehingga `APP_TIMEZONE` diabaikan; jam check-in dan hitungan telat meleset 7 jam dari WIB. Sekarang `env('APP_TIMEZONE', 'Asia/Jakarta')`.
4. **`trustProxies(at: '*')`** di `bootstrap/app.php`: di belakang proxy Vercel, tanpa ini URL/asset dibuat `http://` (mixed content).
5. **Env Vercel disederhanakan jadi 6** (Fase 6): default non-rahasia dipindah ke `api/index.php` dan `config/*`; `DB_USERNAME`, endpoint dan URL Storage diturunkan dari `SUPABASE_PROJECT_REF`.

WAJIB di lokal sebelum push GitHub (sandbox tidak punya PHP/Composer, `composer.lock` belum sinkron):
```bash
composer remove simplesoftwareio/simple-qrcode
composer require league/flysystem-aws-s3-v3:^3.0
composer install
npm install && npm run build
php artisan route:list      # cek tidak ada error / route qr
```
Tanpa langkah ini, build Vercel memasang paket dari lock lama: `simple-qrcode` ikut, `flysystem-aws-s3` tidak ada → upload selfie error.

Belum dites sama sekali (perlu PHP): jalankan `php artisan migrate:fresh --seed` di DB Supabase, login 3 role, absen masuk/keluar, upload lampiran cuti.

### FASE 4 — Migrasi & seed database
Ada 2 cara. Pilih SATU, jangan dua-duanya (DB harus kosong).

**Cara A (disarankan bila tanpa PHP lokal): SQL Editor, folder `supabase/` di project**
1. Supabase → SQL Editor → New query → tempel isi `supabase/01_schema.sql` → Run.
2. New query → tempel isi `supabase/02_seed.sql` → Run.
3. Isi: `01_schema.sql` = 17 tabel + index + FK + CHECK (ganti enum) + tabel `migrations` terisi 12 baris + RLS semua tabel (Fase 5 sudah termasuk). `02_seed.sql` = 3 role, 4 user (password `password`), lokasi kantor contoh, 10 setting.
4. Sudah dites di Postgres 16 lokal: kedua file jalan tanpa error, RLS 17/17 aktif, hash password `$2y$12$` (kompatibel `Hash::check` Laravel). Belum dites dengan aplikasi Laravel jalan.
5. Kalau gagal setengah jalan / ulang dari nol: `drop schema public cascade; create schema public;` lalu jalankan ulang.
6. `supabase/` ada di `.vercelignore`, tidak ikut bundle Vercel.

**Cara B: artisan dari lokal**
1. Buat `.env` lokal berisi kredensial Supabase **Session pooler (5432)**.
2. Generate key: `php artisan key:generate --show` → simpan nilainya untuk Vercel.
3. Jalankan:
   ```bash
   php artisan migrate --force
   php artisan db:seed --force
   ```

**Verifikasi (kedua cara):** Supabase → Table Editor: ada tabel `users, roles, attendances, leaves, overtimes, payrolls, office_locations, settings, audit_logs, password_reset_tokens, sessions, cache, cache_locks, jobs, job_batches, failed_jobs, migrations`. TIDAK ada `qr_codes`.

**Peran folder `database/migrations/` (PHP):** tidak dipakai di Cara A, tapi JANGAN dihapus. Itu sumber skema di kode; tabel `migrations` di DB sudah mencatat 12 nama filenya; dev lokal dan migration baru tetap butuh. Tambah tabel/kolom nanti: `php artisan make:migration ...` lalu `php artisan migrate --force` lewat Session pooler 5432 (hanya migration baru yang jalan). Tanpa PHP lokal: tulis SQL manual di SQL Editor, lalu `INSERT INTO migrations (migration, batch) VALUES ('<nama_file_migration>', 2);` agar sinkron.

**Catatan Fase 4 (hasil cek seeder):**
- Migration sekarang 12 file (13 dikurangi `qr_codes`); `supabase/01_schema.sql` setara dengan 12 file itu. Tidak ada sintaks khas MySQL; `enum` jadi CHECK constraint, `after()` diabaikan Postgres.
- `OfficeLocationSeeder` mengisi lokasi **contoh Jakarta** (-6.2, 106.816666, radius 100 m). Setelah login admin, **ganti ke koordinat kantor asli** (Admin → Office Locations), kalau tidak semua absen ditolak `You are outside office radius`.
- Seed (`02_seed.sql` atau `db:seed`) dijalankan **sekali saja**; ulang akan error karena `email`/`employee_id`/`key` unik.
- Cara B: pakai Session pooler (5432) untuk migrate, bukan Transaction pooler.
- `02_seed.sql` berisi password default `password`; repo GitHub tetap Private dan ganti password setelah live.

### FASE 5 — Keamanan DB (WAJIB)
**Cara A: sudah termasuk di akhir `supabase/01_schema.sql`, lewati langkah ini** (tetap jalankan cek hasil + tes anon key di bawah). **Cara B:** jalankan di Supabase → SQL Editor:
```sql
DO $$
DECLARE r record;
BEGIN
  FOR r IN SELECT tablename FROM pg_tables WHERE schemaname = 'public' LOOP
    EXECUTE format('ALTER TABLE public.%I ENABLE ROW LEVEL SECURITY', r.tablename);
  END LOOP;
END $$;
```
Laravel konek sebagai role `postgres` (bypass RLS) sehingga aplikasi tetap jalan, sedangkan akses lewat anon key terblokir.

**Catatan Fase 5:**
- Cek hasil: `SELECT tablename, rowsecurity FROM pg_tables WHERE schemaname = 'public';` semua `true`.
- Tes anon key: `curl "https://PROJECT_REF.supabase.co/rest/v1/users?select=*" -H "apikey: ANON_KEY" -H "Authorization: Bearer ANON_KEY"` harus balik `[]`, bukan data user.
- Ulangi SQL RLS setiap kali ada migration baru yang membuat tabel baru.
- Opsional: matikan Data API di Project Settings bila ada toggle-nya, aplikasi tidak memakainya.

### FASE 6 — Vercel
1. vercel.com → Add New → Project → import repo GitHub.
2. Framework Preset: **Other**. Build command: `npm run build`. Output dir: kosongkan.
3. Environment Variables, **hanya 6** (centang Production + Preview; tandai Sensitive bila ada):

| Key | Nilai |
|---|---|
| `APP_KEY` | hasil `php artisan key:generate --show` |
| `DB_HOST` | host Transaction pooler, `aws-0-REGION.pooler.supabase.com` |
| `DB_PASSWORD` | password DB Supabase |
| `SUPABASE_PROJECT_REF` | project ref Supabase |
| `SUPABASE_S3_KEY` | Access Key ID S3 |
| `SUPABASE_S3_SECRET` | Secret S3 |

Sisanya otomatis dari kode: `DB_USERNAME` = `postgres.<ref>`, port 6543, `sslmode=require`, endpoint & URL Storage dari ref, bucket `absensi`, `APP_ENV=production`, `APP_DEBUG=false`, log ke stderr, `QUEUE_CONNECTION=sync`, path tulis `/tmp`. Env di dashboard Vercel selalu menang bila ingin menimpa (`api/index.php`, `config/database.php`, `config/filesystems.php`).

4. Deploy. Setiap `git push` ke `main` otomatis deploy ulang.

### FASE 7 — Verifikasi pasca-deploy
- [ ] Halaman login terbuka, CSS/JS (`/build/...`) termuat.
- [ ] Login admin, atasan, karyawan → redirect dashboard sesuai role.
- [ ] Absen masuk: izin kamera + GPS jalan (HTTPS dari Vercel), selfie tersimpan di bucket `absensi`.
- [ ] Ajukan cuti + lampiran → file terbuka dari halaman detail.
- [ ] Export PDF & Excel laporan/payroll.
- [ ] Cek log: Vercel → Project → Logs.

### FASE 8 — Setelah live
- [ ] **Ganti semua password seeder**, ganti email admin, hapus akun contoh.
- [ ] Face recognition: ganti dummy dengan API nyata atau matikan lewat setting `face_recognition_enabled`.
- [ ] Domain custom (opsional): Vercel → Domains.
- [ ] Backup: aktifkan backup harian Supabase (butuh paket berbayar) atau `pg_dump` terjadwal.

---

## 5. Checklist file yang berubah (semua sudah diterapkan di zip, kecuali `composer.lock`)

| File | Aksi |
|---|---|
| `config/database.php` | edit (opsi pgsql) |
| `config/filesystems.php` | edit (disk `supabase`) |
| `.env.example` | edit (pgsql + supabase) |
| `composer.json` / `composer.lock` | edit (`league/flysystem-aws-s3-v3`, opsional `platform-check`) |
| `app/Services/AttendanceService.php` | edit (disk selfie) |
| `app/Http/Controllers/Karyawan/LeaveController.php` | edit (disk lampiran) |
| `app/Models/Leave.php` | edit (`Storage::url`) |
| 4 view blade (lihat 3.3) | edit (`Storage::url`) |
| `api/index.php` | **baru** |
| `vercel.json` | **baru** |
| `.vercelignore` | **baru** (opsional; berisi `tests`, `node_modules`, `storage/logs`, `.git`, `supabase/`) |
| `supabase/01_schema.sql`, `supabase/02_seed.sql`, `supabase/README.md` | **baru** (skema + seed + RLS untuk SQL Editor) |
| 7 file QR (model, service, controller admin, command, view, config, migration `qr_codes`) | **hapus** (lihat 3.7) |
| `AttendanceService`, `Karyawan/AttendanceController`, `check-in.blade.php`, sidebar admin, `admin/dashboard.blade.php`, `routes/web.php`, `routes/api.php`, `Attendance.php`, migration `attendances`, `composer.json` | edit (buang referensi QR, lihat 3.7) |

---

## 6. Risiko & rencana cadangan

| Risiko | Dampak | Cadangan |
|---|---|---|
| Runtime `vercel-php` kurang extension | Excel/PDF error | Matikan fitur export di Vercel, atau pindah host |
| Cold start lambat | Login pertama terasa lambat | Terima, atau pindah host |
| Body upload > 4.5 MB | Lampiran cuti ditolak | Batasi ukuran di validasi (`max:4096`) |
| Pooler + prepared statements | Error `prepared statement ... already exists` | Pastikan `ATTR_EMULATE_PREPARES => true` |

**Cadangan kuat:** Laravel jauh lebih cocok di host yang mendukung PHP penuh (Railway, Render, Fly.io, VPS + Docker). Supabase + GitHub tetap sama, hanya langkah Vercel diganti. Pertimbangkan bila build Vercel terus gagal.

---

## 7. Log perubahan (isi saat dikerjakan)

| Tanggal | Perubahan | Status |
|---|---|---|
| 2026-12-07 | Audit project & susun rencana deploy | selesai |
| 2026-12-07 | Keputusan: bucket Supabase Storage = public | selesai |
| 2026-12-07 | Keputusan: hapus fitur QR; absen hanya GPS + selfie. Daftar hapus di Fase 3.7 | direncanakan, kode belum diubah |
| 2026-12-07 | Fase 0 persiapan lokal (panduan diberikan, dikerjakan user di lokal) | menunggu user |
| 2026-12-07 | Fase 1 GitHub (panduan diberikan; user buat repo private + push) | menunggu user |
| 2026-12-07 | Fase 2 Supabase (panduan diberikan; project, bucket `absensi` public, S3 key) | menunggu user |
| 2026-12-07 | Fase 3 perubahan kode (3.1–3.7, 3.5, 3.6) | selesai di zip, belum dites |
| 2026-12-07 | Keputusan: tetap Vercel | selesai |
| | Fase 3.8 sinkron `composer.lock` (di lokal) | **belum, wajib** |
| 2026-12-07 | Fase 4 migrate + seed (panduan diberikan; hasil cek migration: 12 file, kompatibel Postgres) | menunggu user |
| 2026-12-07 | Dibuat `supabase/01_schema.sql` + `02_seed.sql` (setara 12 migration + seeder + RLS + isi tabel `migrations`). Dites di Postgres 16 lokal: OK. Folder ditambah ke zip + `.vercelignore`. Fase 4 kini punya Cara A (SQL Editor) dan Cara B (artisan) | selesai, user tinggal jalankan |
| 2026-12-07 | Fase 5 RLS (panduan diberikan; SQL + tes anon key; Cara A sudah termasuk di `01_schema.sql`) | menunggu user |
| 2026-12-07 | Fase 6 Vercel (env disederhanakan jadi 6; panduan diberikan) | menunggu user |
| | Fase 7 verifikasi | belum |
| | Fase 8 pasca-live | belum |

## 8. Keputusan
**Sudah diputuskan:**
1. Bucket Storage: **public** (pilihan user, 2026-12-07). Pakai `Storage::disk('supabase')->url(...)`, tanpa `temporaryUrl`. Catatan risiko: URL selfie bisa dibuka siapa saja yang tahu path-nya (`attendance/<type>/<type>_<userId>_<time>.jpg`).

2. Fitur QR dihapus total. Absen check-in/check-out hanya berdasarkan lokasi device (GPS) + selfie (pilihan user, 2026-12-07).

**Masih terbuka:** tidak ada. Siap lanjut Fase 3.8 lalu 0–2, 4–8.
3. Tetap Vercel (keputusan user, 2026-12-07). Cadangan pindah host PHP hanya bila build Vercel gagal terus.
