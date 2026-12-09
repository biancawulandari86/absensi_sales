# HANDOVER — Deploy Absensi Karyawan (Supabase + GitHub + Vercel)

Status: **Fase 3 (perubahan kode) SELESAI di zip `absensikaryawan-vercel-supabase.zip`.** Folder `supabase/` (SQL skema + seed) sudah ditambah dan dites di Postgres 16 lokal. Aplikasi belum dites jalan (tidak ada PHP/Composer di sandbox). Lanjut dari Fase 3.8 di bawah.
Dibuat: 2026-12-07 | Update terakhir: 2026-12-07 (redesign UI Liquid Glass, lihat Bagian 8 dan `design.md`) | Sumber: zip `absensikaryawan-main__1_.zip`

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
| Sudah ditambah | `vercel.json`, `api/index.php`, disk `supabase` (REST API), folder `supabase/` (SQL Editor) |

Akun seeder (default, WAJIB diganti setelah deploy): `admin@example.com`, `atasan@example.com`, `karyawan@example.com`, `karyawan2@example.com` — password `password`.

---

## 2. Hasil audit (hal yang bikin deploy tidak mulus)

1. **Vercel tidak native PHP.** Harus pakai runtime komunitas `vercel-php`. Tidak resmi, ada cold start, extension PHP terbatas.
2. **Filesystem Vercel read-only** (kecuali `/tmp`, sementara & tidak dibagi antar instance).
   - Selfie absen disimpan ke `Storage::disk('public')` → `app/Services/AttendanceService.php` baris ~202.
   - Lampiran cuti disimpan ke disk `public` → `app/Http/Controllers/Karyawan/LeaveController.php` baris 44, 112, 114, 143.
   - Harus pindah ke **Supabase Storage** (final: lewat REST API + adapter custom, tanpa paket S3).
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
                                              +-- File upload : Supabase Storage (REST API, service_role key)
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
4. Ambil **service_role key**: Project Settings → API Keys (tab Legacy: `service_role`, atau secret key baru). RAHASIA, bypass RLS. Dipakai sebagai `SUPABASE_SERVICE_KEY` di Vercel. (S3 access key TIDAK dipakai lagi.)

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
SUPABASE_PROJECT_REF=
SUPABASE_SERVICE_KEY=
```

**3.3 Storage → Supabase (REST API, tanpa paket S3)**
- File baru `app/Support/SupabaseStorageAdapter.php`: adapter Flysystem minimal (write, read, delete, exists, url) lewat HTTP client Laravel ke `https://<ref>.supabase.co/storage/v1/object/<bucket>/<path>`. Header `apikey` = `SUPABASE_SERVICE_KEY` (+ `Authorization: Bearer` bila key berawalan `eyJ`).
- `app/Providers/AppServiceProvider.php`: `Storage::extend('supabase', ...)` mendaftarkan driver.
- Disk di `config/filesystems.php`:
  ```php
  'supabase' => [
      'driver' => 'supabase',
      'project_ref' => env('SUPABASE_PROJECT_REF'),
      'service_key' => env('SUPABASE_SERVICE_KEY'),
      'bucket' => env('SUPABASE_S3_BUCKET', 'absensi'),
      'url' => env('SUPABASE_S3_URL', 'https://'.env('SUPABASE_PROJECT_REF').'.supabase.co/storage/v1/object/public/'.env('SUPABASE_S3_BUCKET', 'absensi')),
      'throw' => true,
      'report' => false,
  ],
  ```
- Alasan tidak pakai S3: `league/flysystem-aws-s3-v3` tidak ada di `composer.lock`, dan sandbox tidak bisa regenerate lock (tanpa PHP/Composer/Packagist). Build Vercel gagal `Required package "league/flysystem-aws-s3-v3" is not present in the lock file`.
- Disk `supabase` dipakai di (sudah diterapkan):
  - `app/Services/AttendanceService.php` (~202): `Storage::disk('supabase')->put(...)`
  - `app/Http/Controllers/Karyawan/LeaveController.php` baris 44, 112, 114, 143
  - `Storage::disk('supabase')->url(...)` di `app/Models/Leave.php` (57), `resources/views/admin/attendances/show.blade.php` (114, 122), `resources/views/atasan/leaves/show.blade.php` (86), `resources/views/karyawan/leave/edit.blade.php` (85), `resources/views/karyawan/leave/show.blade.php` (101)
- Bucket `absensi` harus ada dan **public**.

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
  "framework": null,
  "buildCommand": "npm run build",
  "outputDirectory": "public"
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
- `composer.json` + `composer.lock`: (rencana awal: `composer remove simplesoftwareio/simple-qrcode`; versi final: paket DIBIARKAN supaya cocok dengan `composer.lock`, tidak dipakai kode)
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
- `config/filesystems.php`: disk `supabase` (driver custom `supabase`, REST API Supabase Storage lewat `app/Support/SupabaseStorageAdapter.php`, didaftarkan di `AppServiceProvider::boot()`). TANPA `league/flysystem-aws-s3-v3`, jadi `composer.lock` tidak perlu diubah. Env: `SUPABASE_SERVICE_KEY` (ganti `SUPABASE_S3_KEY`/`SECRET`).
- Selfie & lampiran cuti pindah ke disk `supabase` (`AttendanceService`, `Karyawan/LeaveController`, `Leave.php`, 4 view).
- `.env.example` diganti ke pgsql + variabel Supabase + catatan variabel Vercel.
- File baru: `api/index.php`, `vercel.json`, `.vercelignore`.
- `composer.json`: dikembalikan sesuai `composer.lock` lama (`simple-qrcode` tetap ada tapi tidak dipakai, tidak ada paket S3), `platform-check: false`. Alasan: Vercel build gagal `Required package "league/flysystem-aws-s3-v3" is not present in the lock file`, dan sandbox tidak bisa regenerate lock.

Perubahan tambahan di luar rencana awal (tolong dicek):
1. **Check-out sekarang juga wajib di dalam radius kantor** (sebelumnya GPS check-out dihitung tapi tidak ditolak). Sesuai keputusan "absen berdasarkan lokasi device". Kalau karyawan boleh check-out dari luar kantor, hapus blok `if (!$gpsValidation['valid'])` di `checkOut()`.
2. **Bug lama diperbaiki:** `admin/attendances/show.blade.php` memakai `selfie_check_in/out`, padahal kolom bernama `check_in_photo/check_out_photo` → selfie tidak pernah tampil. Sudah diganti.

3. **Bug timezone diperbaiki:** `config/app.php` hardcode `'timezone' => 'UTC'` sehingga `APP_TIMEZONE` diabaikan; jam check-in dan hitungan telat meleset 7 jam dari WIB. Sekarang `env('APP_TIMEZONE', 'Asia/Jakarta')`.
4. **`trustProxies(at: '*')`** di `bootstrap/app.php`: di belakang proxy Vercel, tanpa ini URL/asset dibuat `http://` (mixed content).
5. **Env Vercel disederhanakan jadi 5** (Fase 6): default non-rahasia dipindah ke `api/index.php` dan `config/*`; `DB_USERNAME`, endpoint dan URL Storage diturunkan dari `SUPABASE_PROJECT_REF`.

Composer: TIDAK wajib lagi sinkron `composer.lock` (disk Supabase pakai REST API, bukan paket S3). Opsional lokal: `composer install`, `npm install && npm run build`, `php artisan route:list`.

Belum dites jalan (perlu PHP): login 3 role, absen masuk/keluar, upload lampiran cuti, tampil selfie. Adapter `SupabaseStorageAdapter` baru lolos cek sintaks.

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
2. `vercel.json` sudah mengatur `framework: null`, `buildCommand: npm run build`, `outputDirectory: public`. Kalau dashboard menampilkan preset **Vite**, ganti ke **Other** (preset Vite mencari folder `dist` → error `STATIC_BUILD_NO_OUT_DIR`).
3. Environment Variables, **hanya 5** (centang Production + Preview; tandai Sensitive bila ada):

| Key | Nilai |
|---|---|
| `APP_KEY` | hasil `php artisan key:generate --show` |
| `DB_HOST` | host Transaction pooler, `aws-0-REGION.pooler.supabase.com` |
| `DB_PASSWORD` | password DB Supabase |
| `SUPABASE_PROJECT_REF` | project ref Supabase |
| `SUPABASE_SERVICE_KEY` | service_role key (Project Settings → API Keys). RAHASIA |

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

## 5. Checklist file yang berubah (semua sudah diterapkan di zip)

| File | Aksi |
|---|---|
| `config/database.php` | edit (opsi pgsql) |
| `config/filesystems.php` | edit (disk `supabase`) |
| `.env.example` | edit (pgsql + supabase) |
| `composer.json` | edit (`platform-check: false`; require sama dengan `composer.lock` lama). `composer.lock` TIDAK diubah |
| `app/Support/SupabaseStorageAdapter.php`, `app/Providers/AppServiceProvider.php` | **baru** / edit (driver disk `supabase`) |
| `app/Services/AttendanceService.php` | edit (disk selfie) |
| `app/Http/Controllers/Karyawan/LeaveController.php` | edit (disk lampiran) |
| `app/Models/Leave.php` | edit (`Storage::url`) |
| 4 view blade (lihat 3.3) | edit (`Storage::url`) |
| `api/index.php` | **baru** |
| `vercel.json` | **baru** (`framework: null`, `outputDirectory: public`) |
| `.vercelignore` | **baru** (opsional; berisi `tests`, `node_modules`, `storage/logs`, `.git`, `supabase/`) |
| `supabase/01_schema.sql`, `supabase/02_seed.sql`, `supabase/README.md` | **baru** (skema + seed + RLS untuk SQL Editor) |
| 7 file QR (model, service, controller admin, command, view, config, migration `qr_codes`) | **hapus** (lihat 3.7) |
| `AttendanceService`, `Karyawan/AttendanceController`, `check-in.blade.php`, sidebar admin, `admin/dashboard.blade.php`, `routes/web.php`, `routes/api.php`, `Attendance.php`, migration `attendances`, `composer.json` | edit (buang referensi QR, lihat 3.7) |

---

## 5b. Riwayat error deploy Vercel & fix

| Error | Penyebab | Fix |
|---|---|---|
| `[STATIC_BUILD_NO_OUT_DIR] No Output Directory named "dist"` | Preset dashboard = Vite | `vercel.json`: `framework: null`, `outputDirectory: public` (atau preset Other) |
| `Required package "league/flysystem-aws-s3-v3" is not present in the lock file` (Exited with 4) | `composer.json` diedit, `composer.lock` tidak sinkron | Buang paket S3, disk `supabase` pakai adapter REST custom, `composer.json` cocok dengan lock |
| Deploy Ready tapi HTTP 500 | `bootstrap/cache` read-only di Vercel (Laravel gagal tulis `packages.php`/`services.php`), penyebab lain bisa APP_KEY/DB | `api/index.php`: `APP_PACKAGES_CACHE`, `APP_SERVICES_CACHE`, `APP_CONFIG_CACHE`, `APP_ROUTES_CACHE`, `APP_EVENTS_CACHE` → `/tmp/*.php`. Cek Vercel → Logs untuk error asli |

Env Vercel final (5): `APP_KEY`, `DB_HOST`, `DB_PASSWORD`, `SUPABASE_PROJECT_REF`, `SUPABASE_SERVICE_KEY`. `APP_KEY` bisa dibuat di Console browser: `'base64:' + btoa(String.fromCharCode(...crypto.getRandomValues(new Uint8Array(32))))`.

Risiko tersisa belum teruji: extension PHP `gd`/`zip` di `vercel-php` (Excel/PDF), adapter Supabase (baru lolos cek sintaks), cold start.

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
| 2026-12-07 | Fase 2 Supabase (panduan diberikan; project, bucket `absensi` public, service_role key) | menunggu user |
| 2026-12-07 | Fase 3 perubahan kode (3.1–3.7, 3.5, 3.6) | selesai di zip, belum dites |
| 2026-12-07 | Keputusan: tetap Vercel | selesai |
| 2026-12-07 | Build Vercel gagal: lock tidak ada `flysystem-aws-s3-v3`. Fix: buang paket itu, disk `supabase` pindah ke adapter REST custom, `composer.json` cocok dengan lock lama | selesai di zip, user push ulang |
| 2026-12-07 | Fase 4 migrate + seed (panduan diberikan; hasil cek migration: 12 file, kompatibel Postgres) | menunggu user |
| 2026-12-07 | Dibuat `supabase/01_schema.sql` + `02_seed.sql` (setara 12 migration + seeder + RLS + isi tabel `migrations`). Dites di Postgres 16 lokal: OK. Folder ditambah ke zip + `.vercelignore`. Fase 4 kini punya Cara A (SQL Editor) dan Cara B (artisan) | selesai, user tinggal jalankan |
| 2026-12-07 | Fase 5 RLS (panduan diberikan; SQL + tes anon key; Cara A sudah termasuk di `01_schema.sql`) | menunggu user |
| 2026-12-07 | Fase 6 Vercel (env disederhanakan jadi 5; panduan diberikan) | menunggu user |
| | Fase 7 verifikasi | belum |
| | Fase 8 pasca-live | belum |

## 8. Keputusan
**Sudah diputuskan:**
1. Bucket Storage: **public** (pilihan user, 2026-12-07). Pakai `Storage::disk('supabase')->url(...)`, tanpa `temporaryUrl`. Catatan risiko: URL selfie bisa dibuka siapa saja yang tahu path-nya (`attendance/<type>/<type>_<userId>_<time>.jpg`).

2. Fitur QR dihapus total. Absen check-in/check-out hanya berdasarkan lokasi device (GPS) + selfie (pilihan user, 2026-12-07).

**Masih terbuka:** tidak ada. Lanjut: pastikan SQL `supabase/` sudah jalan, push perubahan ke GitHub, isi 5 env, deploy, lalu Fase 7–8.
3. Tetap Vercel (keputusan user, 2026-12-07). Cadangan pindah host PHP hanya bila build Vercel gagal terus.
| 2026-12-07 | Redesign UI Liquid Glass sesuai zip `stitch_website_ui_kit_design`; dibuat `design.md` (aturan UI ke depan). Detail di Bagian 8 | selesai di zip, `npm run build` lolos, belum dites di browser/PHP |

| 2026-12-07 | Dropdown glass: `<select>` otomatis jadi dropdown glass (`glass-select.js`), popup date/time ikut tema (`color-scheme`). Detail 8.5 | selesai di zip, smoke test jsdom OK, belum dites di browser |

| 2026-12-07 | Laporan user: HP bisa kamera + GPS tapi submit absen = HTTP 500 di Vercel. Hardening check-in/out (lihat 8.6); penyebab pasti menunggu log Vercel | selesai di zip, belum dites |

---

## 8. Redesign UI — Liquid Glass (2026-12-07)

**Aturan ke depan:** semua perubahan/penambahan UI ikut **`design.md`** (root project). Ubah `design.md` dulu kalau mau ubah desain.

Sumber desain: zip `stitch_website_ui_kit_design` = `admin_dashboard_liquid_glass_ui_kit` (acuan utama layout), `liquid_glass_ui_kit` (kit komponen), `minimal_glassmorphism/DESIGN.md` (token). Konflik antar sumber diputuskan di `design.md` Bagian 0.

### 8.1 File berubah

| File | Aksi |
|---|---|
| `design.md` | **baru**: design system + cara bikin halaman + salinan spesifikasi zip |
| `tailwind.config.js` | `darkMode: 'class'`, font `Outfit`, warna `primary #4a90e2` |
| `resources/css/app.css` | tulis ulang: canvas, `glass-panel`, `liquid-card`, tombol/input, sidebar notch, drawer, SweetAlert, **COMPAT LAYER** untuk halaman lama |
| `resources/js/sidebar-notch.js` | **baru**: gambar path notch sidebar; dipanggil dari `resources/js/app.js` |
| `resources/js/app.js` | import + panggil `initSidebarNotch` |
| `resources/views/layouts/app.blade.php` | tulis ulang: sidebar glass fixed (desktop) + drawer (mobile), header 3 kolom, pill toggle tema + avatar, Outfit via bunny fonts, popup SweetAlert pakai `glass-swal`. Logika Swal flash/`confirmDelete` tetap |
| `resources/views/layouts/guest.blade.php` | glass: login/register/lupa password |
| `resources/views/layouts/sidebar/{admin,atasan,karyawan}.blade.php` | label dibungkus `nav-label` + `nav-tooltip` (rute dan ikon tidak berubah) |
| `resources/views/components/nav-link.blade.php` | tulis ulang (atribut `data-nav-item`, class `glass-nav-active`) |
| `resources/views/components/{primary-button,secondary-button,danger-button,text-input,input-label,modal}.blade.php` | pakai class glass |
| `resources/views/admin/dashboard.blade.php` | tulis ulang sesuai desain; semua variabel controller dipakai sama; slot `sidebar` mati (tidak dipakai layout) dibuang |

Controller, route, model, migration, `supabase/`: **tidak diubah**.

### 8.2 Perilaku baru yang perlu diketahui

1. **Dark jadi default** (sebelumnya light). Pilihan user disimpan di `localStorage.darkMode`; nilai `'false'` = light.
2. **Bug lama diperbaiki:** `tailwind.config.js` tidak punya `darkMode`, jadi default `media` (ikut OS) dan toggle di header tidak berfungsi benar. Sekarang `class`.
3. **Sidebar:** ikon saja; item aktif menampilkan label dan "menjorok" lewat notch SVG. Navigasi tetap full page load (notch langsung di item aktif, tanpa animasi antar halaman). Halaman tanpa item aktif (mis. Profile) = sidebar polos.
4. **Mobile (<768px):** sidebar jadi drawer lewat tombol hamburger di header (sebelumnya sidebar `w-64` fixed menutupi layar).
5. Font berubah dari Inter/Figtree ke **Outfit**.
6. Dropdown user kini menampilkan nama + email; link Profile dan Logout tetap.

### 8.3 Cakupan: sudah vs belum

- **Sudah glass penuh (class `glass-*`):** layout app, layout guest, header, sidebar, drawer, dashboard admin, komponen tombol/input/label/modal.
- **Lewat compat layer (otomatis ikut tema, belum dikonversi manual):** semua halaman lain di `admin/*`, `atasan/*`, `karyawan/*`, `profile/*`, `auth/*`, dashboard atasan dan karyawan. Compat memetakan `bg-white`, `dark:bg-gray-800/700`, input, tabel, tombol `bg-blue-600` dsb ke tampilan glass. Hasil bisa kurang rapi di halaman tertentu (kartu bersarang, warna badge lama `bg-*-100`).
- **Tidak disentuh:** `welcome.blade.php` (landing, CSS sendiri), PDF (`reports/*-pdf`, `pdf/salary-slip`; sengaja, harus tetap putih untuk cetak), halaman email.

### 8.4 Yang belum dites / TODO

- [ ] Belum dilihat di browser (sandbox tanpa PHP). Hanya `npm run build` lolos (CSS 63 kB, JS 82 kB). Cek visual: dashboard admin, login, 1 halaman tabel, form check-in (kamera/GPS), mobile drawer.
- [ ] Cek posisi notch sidebar di berbagai tinggi layar (<580px tinggi: sidebar pindah ke atas, notch tetap dihitung dari posisi link).
- [ ] Konversi bertahap halaman lama ke class `glass-*`, lalu hapus aturan compat yang tidak terpakai (`app.css` bagian COMPAT LAYER).
- [ ] Dashboard atasan dan karyawan: samakan dengan pola `admin/dashboard.blade.php`.
- [ ] `welcome.blade.php`: sesuaikan atau arahkan langsung ke login.
- [ ] Kontras teks di light mode pada halaman lewat compat (cek manual).
- [ ] Setelah merge, jalankan lokal: `npm install && npm run build`. Vercel menjalankan `npm run build` otomatis.

### 8.5 Dropdown & picker (update)

Temuan: di halaman Reports, `<select>` dan popup kalender masih tampilan native putih.

| File | Aksi |
|---|---|
| `resources/js/glass-select.js` | **baru**: ganti semua `<select>` single jadi dropdown glass; select asli tetap tersembunyi (form/validasi/`old()`/Alpine aman). Keyboard + flip ke atas + dukung `optgroup`, `disabled`, reset form |
| `resources/js/app.js` | panggil `initGlassSelects` + observer untuk select yang muncul belakangan |
| `resources/css/app.css` | bagian "Dropdown, date/time picker": `.gs-*`, `color-scheme` light/dark, `accent-color`, ikon kalender |
| `design.md` | bagian 3 |

Batas: popup kalender/jam adalah UI browser, hanya bisa digelapkan (`color-scheme`), tidak bisa di-style bentuknya. Kalender glass penuh = komponen baru (belum dibuat).
Belum dites di browser: buka halaman Reports, klik select Format, cek dropdown di modal/tabel yang `overflow-hidden` (panel bisa terpotong; bila ya, pindahkan `overflow-hidden` dari kartu atau pakai `data-native` di select itu).

### 8.6 Bug: HTTP 500 saat submit absen (2026-12-07)

Gejala: dari HP, kamera dan GPS aktif, submit check-in -> halaman `500 | SERVER ERROR` (Vercel). Penyebab pasti BELUM diketahui (butuh Vercel > Project > Logs). Kandidat, urut kemungkinan:

1. `check_in_address` / `check_out_address` adalah `varchar(255)`, sedangkan `display_name` Nominatim sering >255 karakter -> error Postgres `value too long for type character varying(255)`. **Diperbaiki:** dipotong 255 di `AttendanceService`.
2. Upload selfie ke Supabase gagal (key/bucket/ref salah) -> `UnableToWriteFile`. Bila log berisi `Unable to write file`, cek env `SUPABASE_PROJECT_REF`, `SUPABASE_SERVICE_KEY`, bucket `absensi` ada dan public.
3. Data foto bukan JPEG (prefix `data:image/png`) -> base64 rusak. **Diperbaiki:** prefix data URL apa pun dibuang, decode strict, error jelas bila rusak.
4. Lain: koneksi DB pooler, tabel `settings`/`office_locations` kosong.

Perubahan kode: `app/Services/AttendanceService.php` (potong alamat, parse base64 strict), `app/Http/Controllers/Karyawan/AttendanceController.php` (try/catch di `checkIn` dan `checkOut`: error asli ditulis ke log via `Log::error('Attendance checkIn gagal: ...')` dengan file:baris, user melihat pesan umum, bukan 500). Validasi `address` jadi `max:1000`.
Cara diagnosa: submit absen lagi, buka Vercel > Logs, cari `Attendance checkIn gagal`. Pesan itu menunjuk penyebab sebenarnya.

Update (screenshot 2): pesan error baru muncul di popup, artinya `catch` kena; penyebab asli masih di log Vercel. Dua tambahan:
- Bila env `APP_DEBUG=true`, pesan popup ditambah `[NamaException: pesan]` (maks 300 karakter) supaya bisa dibaca dari HP. Pakai SEMENTARA, kembalikan ke false setelah selesai (pesan bisa membocorkan detail internal).
- Bug dari redesign: `glass-select.js` ikut membungkus `<select>` tersembunyi milik SweetAlert, jadi dropdown kosong muncul di popup. Diperbaiki: select di `.swal2-container` dilewati.

### 8.7 Bug: `boolean = integer` di check-in (2026-12-07, dari log Vercel)

Log Vercel (`Attendance checkIn gagal`, user_id 3, POST `/karyawan/attendance/check-in`):
`SQLSTATE[42883]: operator does not exist: boolean = integer ... select * from "office_locations" where "is_active" = 1 limit 1`

Penyebab: `PDO::ATTR_EMULATE_PREPARES => true` (wajib untuk Supabase Transaction Pooler :6543) + Laravel `prepareBindings()` ubah `true` jadi `(int) 1`. Emulasi inline literal `1` -> Postgres tolak `boolean = integer`. Kode sudah benar (`where('is_active', true)` di `GpsValidationService` baris 14 & 43); masalah di layer koneksi. Akibat: check-in gagal di langkah validasi GPS, **tidak ada data masuk** ke `attendances`/Storage.
Berlaku juga untuk INSERT/UPDATE kolom boolean (`office_locations.is_active` dari admin form) -> fix global, bukan per query.

Fix:
| File | Aksi |
|---|---|
| `app/Support/PgsqlConnection.php` | **baru**: extend `PostgresConnection`, `prepareBindings()` kirim bool sebagai `'true'`/`'false'` |
| `app/Providers/AppServiceProvider.php` | `register()`: `Connection::resolverFor('pgsql', ...)` pakai kelas di atas |

Catatan lain dari log: sebelum 06:30 ada error check-in lain (stack trace terpotong, kemungkinan versi deploy lama). Log lengkap bila muncul error baru: cari `Attendance checkIn gagal`.
Cek pasca-deploy: absen dari HP -> baris baru di tabel `attendances` + selfie di bucket `absensi`. Admin -> Office Locations: pastikan lokasi aktif ada dan koordinat asli (seed = Jakarta, radius 100 m), kalau tidak muncul `You are outside office radius`.
Belum dites (sandbox tanpa PHP).

| 2026-12-07 | Fix `boolean = integer` (log Vercel): `PgsqlConnection` + resolver di `AppServiceProvider`. Detail 8.7 | selesai di zip, belum dites |

### 8.8 UI: hapus brand "Laravel", picker tanggal/jam glass, angka tanpa spinner (2026-12-07)

Permintaan user (screenshot dashboard admin): hapus tulisan "Laravel" di kiri atas; kalender/jam ikut design system; input angka tanpa panah naik/turun.

| File | Aksi |
|---|---|
| `resources/views/layouts/app.blade.php` | header desktop + drawer mobile: nama app dihapus, hanya role user (mis. "Administrator") |
| `config/app.php` | default `APP_NAME` jadi `Absensi` (sebelumnya `Laravel`; ini yang tampil di judul tab). Set env `APP_NAME` di Vercel untuk nama sendiri |
| `resources/js/glass-picker.js` | **baru**: `<input type=date|time|month>` otomatis jadi popup glass (kalender Senin-Minggu, pilih bulan, kolom jam:menit, tombol Clear/Today/Now/Done). Input asli tetap ada tersembunyi, nilai format sama dengan native (`YYYY-MM-DD`, `HH:MM`, `YYYY-MM`). Panel `position: fixed`, tidak terpotong `overflow-hidden` |
| `resources/js/app.js` | panggil `initGlassPickers` + observer; wheel mouse tidak ubah input angka |
| `resources/css/app.css` | `input[type=number]` tanpa spin button; bagian "Glass picker" (`.gp-*`) |
| `design.md` | bagian 3: aturan picker, input angka, brand |

Tes: `npm run build` lolos (CSS 67.8 kB, JS 94 kB). Smoke test jsdom OK: pilih tanggal, ganti bulan, clear, jam, bulan, re-init tidak dobel, nilai masuk FormData, `data-native` dilewati. Belum dilihat di browser/HP asli.
Batas: belum ada `min`/`max`/`step` (view saat ini tidak pakai). Teks picker Inggris (sama dengan UI). Halaman yang pakai filter GET (`date`, `period`, `month`) tetap kirim nilai sama.

| 2026-12-07 | Hapus brand "Laravel", picker date/time/month glass, input angka tanpa spinner. Detail 8.8 | selesai di zip, build lolos, belum dites di browser |

### 8.9 Fix: dropdown/kalender/jam ketimpa kartu dan posisi jauh (2026-12-07)

Gejala (screenshot Settings + Attendance): popup jam tertutup kartu di bawahnya; popup kalender muncul jauh dari input; dropdown filter juga bisa ketimpa.
Penyebab: kartu `glass-panel` punya `backdrop-filter` (dan `liquid-card` transform). Itu membuat stacking context baru + containing block untuk `position: fixed`/`absolute`. Akibatnya (1) `z-index` panel tidak pernah menang atas kartu sesudahnya, (2) `fixed` dihitung relatif ke kartu, bukan layar, jadi koordinat meleset.
Fix: panel dropdown dan picker dipindah ke `<body>` saat dibuka (portal), `position: fixed`, `z-index: 1000`, posisi dihitung dari `getBoundingClientRect()` tombol, flip ke atas bila ruang bawah kurang, ikut reposisi saat scroll/resize. Klik di dalam panel tidak dianggap klik luar. Hanya satu popup terbuka sekali waktu.

| File | Aksi |
|---|---|
| `resources/js/glass-picker.js` | panel di-portal ke body, klik luar cek `.gp, .gp-panel`, scroll listener abaikan scroll di dalam panel |
| `resources/js/glass-select.js` | sama: portal, `place()`, hapus `closeAll` + class `gs-up` |
| `resources/css/app.css` | `.gs-panel` `fixed`, `z-index: 1000`, `width: max-content`; `.gp-panel` z-index 1000; hapus `.gs-gs-up` |

Aturan baru (masuk `design.md`): popup apa pun (dropdown, picker, tooltip besar) di dalam `glass-panel` WAJIB di-portal ke `<body>`. Jangan pakai `absolute`/`z-index` di dalam kartu.
Tes: `npm run build` lolos, jsdom OK (panel parent = BODY, pilih nilai, klik luar tutup, satu terbuka). Belum dites di browser/HP.

| 2026-12-07 | Fix popup ketimpa/posisi jauh: portal ke body untuk select + picker. Detail 8.9 | selesai di zip, belum dites di browser |

### 8.10 Hapus label role di kiri atas (2026-12-07)
Permintaan user: tulisan "Administrator" di kiri atas dihapus supaya bersih. `resources/views/layouts/app.blade.php`: blok role dihapus di header desktop dan drawer mobile. Kolom kiri header tetap ada (grid 3 kolom) supaya judul halaman tetap di tengah; di mobile isinya tombol hamburger. Role tidak tampil lagi di layout (dropdown avatar hanya nama + email); judul halaman seperti "Admin Dashboard" tetap menunjukkan konteks. Mau role muncul lagi: tambah `{{ auth()->user()->getRoleName() }}` di dropdown avatar. `design.md` bagian 3 diupdate.

| 2026-12-07 | Hapus label role "Administrator" di header/drawer. Detail 8.10 | selesai di zip |

### 8.11 Filter Leave Requests + Overtime Requests (2026-12-07)

Permintaan user: halaman Leave Request dan Overtime Request diberi filter. Berlaku untuk admin DAN atasan (4 halaman).

Filter (form GET, glass, komponen `<x-request-filter>`): Status (pending/approved/rejected), Employee, Type (khusus Leave: annual/sick/unpaid/other), From, To, tombol Filter + Reset (Reset muncul bila ada filter aktif). Pagination `withQueryString()` supaya filter tidak hilang di halaman 2.
Semantik tanggal: Overtime = `date` antara From-To. Leave = cuti yang beririsan dengan rentang (`end_date >= from` dan `start_date <= to`).
Atasan: dropdown Employee dan data tetap dibatasi bawahan (`supervisor_id`), filter `user_id` tidak bisa menembus batas itu.
Validasi input filter (`in:` status/type, `date`); nilai invalid = redirect back + error.

| File | Aksi |
|---|---|
| `resources/views/components/request-filter.blade.php` | **baru**: komponen filter (props `employees`, `showType`) |
| `app/Http/Controllers/Admin/{Leave,Overtime}Controller.php` | `index(Request)`: validasi + filter + `$employees` |
| `app/Http/Controllers/Atasan/{Leave,Overtime}Controller.php` | sama, dibatasi bawahan |
| `resources/views/{admin,atasan}/{leaves,overtimes}/index.blade.php` | pasang `<x-request-filter>`; tab status lama (atasan, tidak berfungsi karena controller mengabaikan `status`) dibuang |

Bug lama ditemukan dan diperbaiki: controller atasan me-render `atasan.leave.index/show` dan `atasan.overtime.index/show` (singular) padahal foldernya `atasan/leaves` dan `atasan/overtimes` (plural) -> View not found/500. Sekarang pakai nama plural.

TEMUAN BELUM DIKERJAKAN: `resources/views/admin/leaves/show.blade.php` dan `admin/overtimes/show.blade.php` TIDAK ADA, padahal route `admin.leaves.show` / `admin.overtimes.show` dan link "View" di tabel memanggilnya -> klik View di admin = 500. Perlu dibuat (bisa salin dari `atasan/leaves/show` dan `atasan/overtimes/show`, ganti route ke `admin.*`). Juga: filter Attendance admin punya dropdown Employee kosong (`<!-- Add user options here -->`).
Belum dites (sandbox tanpa PHP); `npm run build` lolos.

| 2026-12-07 | Filter Leave/Overtime (admin + atasan), komponen `request-filter`, fix nama view atasan. Detail 8.11 | selesai di zip, belum dites |

### 8.12 Users: Add New User jadi popup + tombol aksi berwarna (2026-12-07)

Permintaan user (screenshot halaman Users): Add New User jadi pop up; kolom Actions dibuat seperti card/chip supaya View, Edit, Delete kelihatan bedanya.

- **Add New User = popup** (`<x-modal name="create-user">`) di `admin/users/index.blade.php`. Form sama dengan halaman create (nama, email, password, phone, employee ID, position, base salary, role, supervisor), style glass, dropdown pakai glass select. Submit POST ke `admin.users.store` (controller `store` tidak diubah). Bila validasi gagal, Laravel redirect back ke index dengan `old()` + error, dan popup terbuka lagi lewat hidden `_form=create-user` + `:show="old('_form') === 'create-user'"`. Tutup: tombol X, Cancel, klik luar, Esc.
- `UserController@index` sekarang juga kirim `$roles` dan `$supervisors` ke view. Route/halaman `admin.users.create` TETAP ada (fallback), tidak dihapus.
- **Actions**: chip dengan ikon + warna beda. View = biru, Edit = kuning, Delete = merah (kelas `act-btn act-view|act-edit|act-delete` di `app.css`, terbaca di light dan dark). Delete tidak lagi pakai `confirm()` browser; pakai `confirmDelete()` (SweetAlert glass, sudah ada di layout) dengan form id `del-user-{id}`. Admin tidak bisa hapus akun sendiri (tetap).
- `components/modal.blade.php`: focus trap Tab sekarang melewati elemen tersembunyi (`aria-hidden="true"` / `tabindex=-1`), supaya Tab tidak masuk ke `<select>` asli yang disembunyikan glass-select.
- `design.md` poin 8: aturan chip aksi + form tambah data singkat = popup.

Belum: Edit user masih halaman terpisah (`admin/users/edit`), bukan popup. Chip `act-btn` baru dipasang di halaman Users; halaman tabel lain (Leaves, Overtimes, Attendances, dll) belum.
Belum dites (sandbox tanpa PHP); `npm run build` lolos.

| 2026-12-07 | Users: Add New User popup, chip View/Edit/Delete berwarna, delete pakai SweetAlert, fix focus trap modal. Detail 8.12 | selesai di zip, belum dites |

---

## 9. PIVOT: Absensi SALES (2026-12-07)

Permintaan user: project sebelumnya = absensi 1 kantor. Diubah jadi absensi sales: lokasi kantor dihapus; check-in/check-out; timestamp tercetak di foto (tidak bisa diubah); data customer yang dikunjungi; peta titik A ke titik B pakai Leaflet.

### 9.1 Keputusan (asumsi, bisa diubah)
1. Role tetap `admin/atasan/karyawan` (karyawan = sales). Tidak ganti nama role.
2. Dua level absen: (a) check-in/out KERJA harian (tetap tabel `attendances`), (b) check-in/out KUNJUNGAN per customer (tabel baru `visits`). Kunjungan hanya boleh bila sudah check-in kerja dan belum check-out kerja; satu kunjungan berjalan sekali waktu; check-out kerja ditolak bila ada kunjungan berjalan.
3. Tanpa lokasi kantor, tanpa validasi radius kantor. Validasi GPS = koordinat masuk akal + akurasi <= 150 m (`GpsValidationService::MAX_ACCURACY`).
4. Radius customer (`settings.visit_radius`, default 300 m) hanya MENANDAI kunjungan `is_off_location`, tidak menolak.
5. Customer dimiliki sales (`customers.user_id`); `user_id` NULL = pool bersama. Sales hanya lihat/ubah miliknya + pool. Admin kelola semua (tambah/edit/hapus, pilih sales pemilik atau Pool). Atasan lihat kunjungan bawahan (`supervisor_id`).
6. Customer yang punya riwayat kunjungan tidak bisa dihapus (FK RESTRICT); nonaktifkan lewat Edit.

### 9.2 Foto bertimestamp "tidak bisa diubah"
- Kamera live saja (`getUserMedia`), tidak ada input file/galeri.
- Server mencap baris teks (jenis, tanggal-jam SERVER + WIB, nama, koordinat +/-akurasi, alamat, nama customer) langsung ke piksel foto dengan GD (`app/Services/PhotoStampService.php`, font `resources/fonts/stamp.ttf` = DejaVu Sans Bold). Jam HP tidak dipakai (browser menghitung jam server dari `serverEpoch` + `performance.now()`).
- Browser kirim foto mentah (`photo_data`) + foto bercap (`photo_stamped`). Server cap ulang yang mentah. Bila ekstensi GD tidak ada (runtime `vercel-php` belum dicek), pakai `photo_stamped` dari browser (sumber cap `client`, lebih lemah).
- SHA-256 foto akhir disimpan (`*_photo_hash`) dan tampil di halaman detail untuk audit. Nama file di bucket diberi suffix acak (bucket public, sebelumnya mudah ditebak).
- Batas jujur: GPS browser tetap bisa dipalsukan (fake GPS) dan tidak ada verifikasi bahwa kamera benar-benar live selain tidak adanya input file. Cap server mencegah ubah teks/waktu setelah upload, tidak mencegah foto layar.

### 9.3 Peta Leaflet
- `leaflet` ditambah ke `package.json` (npm). `resources/js/route-map.js`: mode `route` (rute harian A,B,C...), `pick` (pilih titik customer: klik/geser pin + cari alamat Nominatim + lokasi saya), `ab` (A = posisi sales dari event `geo`, B = customer pilihan, jarak + tombol buka Google Maps).
- Rute jalan lewat OSRM publik `router.project-osrm.org` (demo, tidak untuk trafik tinggi; produksi: host OSRM sendiri atau OpenRouteService). Gagal/timeout 8 dtk = garis lurus.
- Tile OSM standar; dark pakai filter CSS (CARTO publik minta API key sejak 2026-12). Override `VITE_MAP_TILE_URL`.
- Peta tampil di: Karyawan Visits (rute hari X), Admin/Atasan Visits (pilih satu sales + satu tanggal), Admin Attendance detail (rute hari itu), detail kunjungan (A check-in, B check-out, C titik customer), form kunjungan (A -> B), form customer (pilih titik).

### 9.4 File
| File | Aksi |
|---|---|
| `database/migrations/2026_12_07_150000_create_sales_tables.php` | **baru**: drop `office_locations`; attendances + `check_*_accuracy`, `check_*_photo_hash`; tabel `customers`, `visits` |
| `supabase/03_sales.sql` | **baru**: SQL setara untuk DB Supabase yang SUDAH jalan (jalankan sekali di SQL Editor); + setting `visit_radius`, RLS, catat di `migrations` |
| `app/Models/Customer.php`, `Visit.php` | baru; `User` + relasi `customers()`/`visits()`; `Attendance` fillable baru |
| `app/Support/Geo.php` | baru: Haversine, validasi koordinat, format jarak |
| `app/Services/PhotoStampService.php` | baru: cap GD + hash |
| `app/Services/VisitService.php`, `RouteBuilder.php` | baru: logika kunjungan, susun titik rute harian |
| `app/Services/AttendanceService.php`, `GpsValidationService.php` | tulis ulang: tanpa kantor, cap foto, hash, akurasi; check-out ditolak bila kunjungan berjalan |
| `Karyawan/{Customer,Visit}Controller`, `Admin/{Customer,Visit}Controller`, `Atasan/VisitController` | baru |
| `Karyawan/AttendanceController`, `Admin/AttendanceController`, `Admin/SettingController`, `Karyawan/DashboardController` | edit (validasi `accuracy`/`photo_stamped`; dropdown Employee admin; setting `visit_radius`; stat kunjungan) |
| `routes/web.php` | hapus `office-locations`; tambah customers/visits 3 role |
| `resources/js/route-map.js`, `capture-form.js`, `app.js`, `app.css` | baru/edit (peta, kamera+GPS Alpine `captureForm`, style `.glass-map`, `.gm-pin`, `.badge`) |
| `resources/views/components/{route-map,capture-form}.blade.php` | baru |
| `resources/views/karyawan/{customers,visits}/*`, `visits/{manage,detail}`, `admin/customers/*` | baru (glass penuh) |
| `karyawan/attendance/{index,check-in,check-out}`, `admin/attendances/show`, sidebar 3 role, `karyawan/dashboard` | ditulis ulang / ditambah |
| HAPUS | `OfficeLocation` model, `OfficeLocationController`, `OfficeLocationSeeder`, route `office-locations`, bagian GPS di Settings |
| `design.md` bagian 5, `README.md`, `INSTALLATION.md` | update |

Bug lama ikut diperbaiki: `admin/attendances/show` memakai kolom `check_in_lat/check_in_location` yang tidak ada; dropdown Employee + opsi status filter Attendance admin kosong/salah (`present/late` padahal enum `valid/invalid/pending`).

### 9.5 Cara deploy perubahan ini
1. Supabase SQL Editor: jalankan `supabase/03_sales.sql` (sekali). DB baru dari nol: `01` + `02` + `03`.
2. `git push`; Vercel build jalankan `npm run build` (ada dependency baru `leaflet`, `package-lock.json` ikut diubah, commit keduanya).
3. Login sales -> Customers -> tambah customer + titik -> Attendance check-in -> Visits -> Mulai Kunjungan.
4. Cek di Vercel log: apakah GD aktif (sumber cap `server`)? Cara: buka detail foto, bila teks cap bergaya DejaVu besar di bawah = server.

### 9.6 Belum dites / TODO
- [ ] SEMUA belum dijalankan (sandbox tanpa composer install; hanya `php -l` semua file, cek keseimbangan direktif Blade, tes `PhotoStampService` GD, tes `Geo`, `npm run build` lolos). Tes di browser/HP: kamera + GPS, form kunjungan A->B, peta rute, pilih titik customer.
- [ ] Cek ekstensi GD di `vercel-php`; bila tidak ada, cap server tidak jalan (cadangan cap browser).
- [ ] Face recognition masih dummy (acak 70-95) dan MASIH aktif untuk absen kerja bila setting `face_recognition_enabled` true; foto kunjungan tidak memakainya.
- [ ] Admin SUDAH bisa tambah/edit/hapus/pindah-pemilik customer (form `customers/_form`, pilih sales atau Pool). Belum ada import customer CSV.
- [ ] Laporan PDF/Excel belum memuat kunjungan; payroll belum memakai data kunjungan (target/insentif sales).
- [ ] Dashboard admin/atasan belum ada widget kunjungan; halaman lama masih lewat compat layer.
- [ ] Tile OSM + OSRM publik: cek ketentuan pemakaian bila trafik besar; produksi pakai provider tile berbayar/self-host.

| 2026-12-07 | Pivot absensi sales: hapus lokasi kantor, customers + visits, foto bercap server, peta Leaflet. Detail Bagian 9 | selesai di zip, belum dites |

## 10. Atasan: customer tim + rekap kunjungan per sales (2026-12-07)

Permintaan: atasan bisa lihat data customer milik sales + laporan kunjungan per sales, sesuai setingan atasannya (tiap atasan beda sales).

### 10.1 Keputusan
1. Scope = `users.supervisor_id` (sudah ada). Admin atur pemetaan di Users -> field Supervisor (sales A -> atasan X, sales B -> atasan Y). Tidak ada tabel/migrasi baru, tidak perlu SQL Supabase.
2. Atasan lihat customer yang `user_id`-nya bawahan langsung. Customer pool (`user_id` NULL) dan milik sales atasan lain TIDAK tampil; akses langsung via URL = 403.
3. Customer read-only untuk atasan (tanpa tambah/edit/hapus). Admin tetap kelola.
4. Rekap kunjungan per sales (total, selesai, berjalan, customer unik, off-location, total durasi) tampil di halaman Visits admin + Team Visits atasan; mengikuti filter (sales/customer/tanggal/status). Tanpa filter tanggal = semua periode.

### 10.2 File
| File | Aksi |
|---|---|
| `app/Http/Controllers/Atasan/CustomerController.php` | baru: index (cari, filter sales, status) + show, scope bawahan |
| `resources/views/atasan/customers/{index,show}.blade.php` | baru (turunan admin, tanpa aksi edit) |
| `routes/web.php` | + `atasan.customers.index/show` |
| `resources/views/layouts/sidebar/atasan.blade.php` | + menu Team Customers |
| `app/Models/Visit.php` | + `summaryPerUser($query)` (SQL `count(*) filter (where ...)`, khusus Postgres) |
| `Atasan/VisitController`, `Admin/VisitController` | kirim `$summary` ke view |
| `resources/views/visits/manage.blade.php` | + kartu Rekap per sales |

### 10.3 TODO
- [ ] Belum dites jalan (sandbox tanpa PHP). Tes: 2 atasan, tiap atasan 1-2 sales berbeda; cek tiap atasan hanya lihat sales/customer sendiri; buka URL customer atasan lain = 403.
- [ ] Sales tanpa supervisor tidak terlihat oleh atasan manapun (hanya admin).
- [ ] Laporan PDF/Excel kunjungan per sales (belum).
- [ ] Widget kunjungan di dashboard atasan (belum).

| 2026-12-07 | Atasan: customer tim (read-only) + rekap kunjungan per sales, scope supervisor_id. Detail Bagian 10 | selesai di zip, belum dites |

## 11. Dashboard admin + atasan: ranking kunjungan + kalender (2026-12-07)

Permintaan: ubah layout dashboard (kalender 1 bulan), kunjungan terbanyak per sales dengan filter minggu/bulan.

### 11.1 Isi
1. Komponen `x-visit-insights` (`resources/views/components/visit-insights.blade.php`) dipakai dashboard Admin (semua sales) dan Atasan (bawahan saja, `supervisor_id`).
2. Filter periode: toggle Minggu | Bulan + panah periode sebelumnya/berikutnya (`?period=week|month&offset=0,-1,..`, maks mundur 24, tidak bisa ke masa depan). Minggu = Senin-Minggu.
3. KPI kunjungan: total, sales aktif / total tim, customer dikunjungi (dijumlah per sales), off-location.
4. Ranking kunjungan terbanyak per sales (bar, medali 1-3, selesai/customer/off-location). Klik baris -> Visits terfilter sales + rentang periode.
5. Kalender 1 bulan (bulan dari awal periode), heatmap jumlah kunjungan per hari, tooltip kunjungan/sales/check-in kerja, hari ini diberi ring. Klik tanggal -> Visits `?date=`.
6. Dashboard atasan ditulis ulang glass penuh (sebelumnya kelas `bg-white dark:bg-gray-800` lama + slot sidebar usang). Absensi tim hari ini kini daftar semua bawahan (belum check-in = Belum).

### 11.2 File
| File | Aksi |
|---|---|
| `app/Services/DashboardInsights.php` | baru: `build($team, $period, $offset)`, `allSales()`. SQL `count(*) filter (where ...)` khusus Postgres |
| `Admin/DashboardController`, `Atasan/DashboardController` | edit: kirim `$insight` |
| `resources/views/components/visit-insights.blade.php` | baru |
| `resources/views/atasan/dashboard.blade.php` | tulis ulang |
| `resources/views/admin/dashboard.blade.php` | + `<x-visit-insights>` setelah KPI |

### 11.3 TODO
- [ ] Belum dites jalan (sandbox tanpa PHP). Cek: filter minggu/bulan, panah periode, kalender, klik tanggal/sales, dark + light mode, mobile.
- [ ] Dashboard karyawan masih kelas lama.
- [ ] Nama bulan English (locale `en`); set `APP_LOCALE=id` bila mau Indonesia (cek dampak teks lain).

| 2026-12-07 | Dashboard admin+atasan: ranking kunjungan minggu/bulan + kalender heatmap. Detail Bagian 11 | selesai di zip, belum dites |


## Fix upload foto Supabase (2026-12-07)
- `SupabaseStorageAdapter::http()` selalu kirim `apikey` + `Authorization: Bearer <service key>` (sebelumnya Bearer hanya bila key awalan `eyJ`, key `sb_secret_` gagal 400 InvalidRequest).

## 12. Redesign halaman login (2026-12-07)
Permintaan: ubah login pakai zip desain `stitch_website_ui_kit_design__1_` (`code.html` + `screen.png`).
- `resources/views/auth/login.blade.php`: tulis ulang, halaman mandiri (tanpa `<x-guest-layout>`), dark terkunci, font Outfit, tombol mata tampil/sembunyi password (Alpine). Field tetap `email`/`password`/`remember`, route `login` dan `password.request` tidak berubah.
- `resources/css/app.css`: tambah blok `Halaman Login` (`.login-app`, `.login-card`, `.login-card-glow`, `.login-heading`, `.login-label`, `.login-input`, `.login-btn`).
- `design.md`: tambah Bagian 6 (aturan login).
- Halaman auth lain (register, forgot/reset/confirm password) tidak diubah, masih `guest-layout`.
- Dites: `npm run build` lolos, render statis cocok dengan `screen.png`. Belum dites jalan di Laravel (sandbox tanpa PHP): cek submit login, pesan error validasi, "Remember me", link forgot password, mobile.

| 2026-12-07 | Login pakai desain zip stitch. Detail Bagian 12 | selesai di zip, belum dites jalan |


## 13. Jam kerja dihapus + payroll per user (2026-12-08)

Permintaan: absensi untuk visit sales, jam kerja fleksibel -> hapus pengaturan jam kerja. Setelan payroll beda tiap sales (atasan juga) -> tidak global.

### 13.1 Keputusan
1. Hapus setting `work_start_time`, `work_end_time`, `late_tolerance` (UI, validasi, seeder, DB). Tanpa jam kerja, telat/pulang cepat tidak bisa dihitung: `late_duration` dan `early_leave_duration` selalu 0.
2. Setelan payroll pindah ke kolom per user (`users.overtime_rate_per_hour`, `users.leave_deduction_per_day`, decimal(15,2) default 0). `base_salary` sudah per user. Berlaku semua role, jadi sales dan atasan bisa beda tarif.
3. Denda telat per menit dihapus (tidak ada acuan). `payrolls.late_penalty` dan `early_leave_penalty` tetap di tabel (isi 0) supaya view/PDF slip tidak rusak.
4. Generate payroll tanpa pilih user = semua `karyawan` + `atasan`.

### 13.2 File
| File | Aksi |
|---|---|
| `database/migrations/2026_12_08_100000_add_payroll_rates_to_users.php` | baru: tambah 2 kolom, salin nilai global lama ke semua user, hapus 6 setting |
| `supabase/04_payroll_per_user.sql` | baru: SQL setara untuk DB Supabase yang sudah jalan (jalankan sekali, setelah 03) |
| `app/Models/User.php` | fillable + 2 kolom |
| `app/Http/Controllers/Admin/UserController.php` | validasi + simpan 2 field (nullable, kosong = 0) |
| `resources/views/admin/users/{index,create,edit,show}.blade.php` | input/tampil Overtime Rate + Leave Deduction |
| `app/Services/PayrollService.php` | tarif dari `$user`; hapus hitung denda telat/pulang cepat |
| `app/Services/AttendanceService.php` | hapus pemakaian jam kerja + helper telat/pulang cepat |
| `app/Http/Controllers/Admin/{Setting,Payroll}Controller.php` | validasi setting dikurangi; generate ikut atasan |
| `resources/views/admin/settings/index.blade.php` | hapus section Work Hours + Payroll Settings |
| `database/seeders/SettingSeeder.php`, `supabase/02_seed.sql`, `supabase/README.md` | seed 6 setting dibuang; README tambah 03 + 04 |

### 13.3 Cara deploy
1. Supabase SQL Editor: jalankan `supabase/04_payroll_per_user.sql` sekali. DB baru dari nol: 01 + 02 + 03 + 04.
2. `git push`, Vercel redeploy.
3. Admin -> Users -> isi Overtime Rate + Leave Deduction tiap sales/atasan (awal = nilai global lama).

### 13.4 TODO
- [ ] Belum dites jalan (sandbox tanpa PHP). Tes: Settings, Users popup/Edit/Show, check-in/out, generate payroll 2 user tarif beda.
- [ ] Payroll sales belum pakai data kunjungan (target/insentif per sales). Bisa jadi setelan per user juga.
- [ ] `total_work_days` payroll masih hari kerja Senin-Jumat; sales fleksibel, pertimbangkan ganti ke hari ada check-in.
- [ ] Badge/kolom "telat" di view lama sekarang mati; bersihkan bertahap.

| 2026-12-08 | Hapus jam kerja dari Settings; payroll (lembur, potongan cuti) per user untuk sales + atasan. Detail Bagian 13 | selesai di zip, belum dites |


## 14. Overtime dihapus + Leave jadi Izin (2026-12-08)

Permintaan: menu Overtime dan Leave dihapus, diganti menu pengajuan izin / tidak masuk.

### 14.1 Keputusan
1. Overtime dihapus total. Alasan: jam kerja sales fleksibel, lembur tidak punya acuan. Tabel `overtimes` dibiarkan di DB (tidak ada drop otomatis).
2. Leave tidak dibuang tapi diubah jadi Izin: struktur (tanggal mulai/selesai, jenis, alasan, lampiran, status, approver, catatan) sudah cocok. Tabel `leaves`, model `Leave`, nama route `*.leaves.*` TETAP (hindari migrasi besar); yang berubah URL (`/izin`) dan label UI.
3. Jenis izin: label baru, nilai DB lama. `Leave::TYPES` = sick Sakit, unpaid Izin, annual Cuti, other Lainnya. Satu sumber untuk form, filter, tampilan (`$leave->typeLabel()`).
4. Potongan payroll = hari izin approved x `users.leave_deduction_per_day` (semua jenis; mau sakit tidak dipotong -> ubah `PayrollService::calculateLeaveDeduction`).

### 14.2 File
| File | Aksi |
|---|---|
| `Admin/Atasan/Karyawan OvertimeController`, `app/Models/Overtime.php` | HAPUS |
| `resources/views/{admin/overtimes,atasan/overtimes,karyawan/overtime}`, `reports/overtime-pdf` | HAPUS |
| `routes/web.php` | hapus semua route overtime + `reports.overtime`; path leaves jadi `/izin` (resource karyawan: `Route::resource('izin', ...)->names('leaves')->parameters(['izin' => 'leave'])`) |
| `app/Models/Leave.php` | + `TYPES`, `typeLabel()` |
| `app/Models/User.php`, `Admin/UserController`, `admin/users/{index,create,edit,show}` | hapus tarif lembur; label Potongan Izin |
| `app/Services/PayrollService.php`, `pdf/salary-slip`, `payrolls/show` (admin+karyawan) | bonus lembur dibuang (`overtime_bonus` kolom tetap, isi 0); label Potongan Izin / Hari Izin |
| `Admin/ReportController`, `admin/reports/index` | hapus laporan overtime; Leave Report -> Laporan Izin |
| `Admin/Atasan/Karyawan DashboardController` + 3 view dashboard | hapus hitungan/panel overtime; kartu "izin menunggu persetujuan" |
| `Atasan/ApprovalController`, `atasan/approvals/index` | hanya izin; variabel `$leaves` (sebelumnya salah nama) |
| `layouts/sidebar/{admin,atasan,karyawan}` | hapus menu Overtime; menu Leave -> Izin / Izin Tim |
| `resources/views/{karyawan/leave,admin/leaves,atasan/leaves}`, `components/request-filter` | label Indonesia, jenis dari `Leave::TYPES` |
| `resources/views/admin/leaves/show.blade.php` | BARU (selama ini hilang, View = 500) |
| `{admin,atasan}/leaves/show` | buang `@method('PUT')` (route approve/reject = POST) |
| `*LeaveController` (3) | pesan flash Indonesia |
| `database/migrations/2026_12_08_120000_drop_overtime_rate_from_users.php`, `supabase/05_drop_overtime.sql` | BARU: drop `users.overtime_rate_per_hour` |
| `RoleSeeder`, `supabase/02_seed.sql`, `supabase/README.md` | deskripsi role + daftar SQL |

### 14.3 Cara deploy
1. Supabase SQL Editor: `supabase/05_drop_overtime.sql` sekali (urut setelah 03 dan 04). DB baru dari nol: 01 + 02 + 03 + 04 + 05.
2. `git push`, Vercel redeploy.
3. Bookmark/link lama `/karyawan/leaves` dst tidak berlaku lagi, pakai `/karyawan/izin`.

### 14.4 TODO
- [ ] Belum dites jalan (sandbox tanpa PHP). Cek Blade/PHP hanya statis.
- [ ] Izin belum memengaruhi tabel `attendances` (hari izin approved tidak otomatis tercatat "izin" di rekap absensi). Opsional: tandai hari itu di rekap + dashboard.
- [ ] Opsi sakit tanpa potongan; lampiran wajib untuk sakit.
- [ ] Drop tabel `overtimes` manual bila sudah pasti tidak dipakai.
- [ ] View izin lama (karyawan/admin/atasan) masih gaya lama (bukan glass); konversi bertahap.

| 2026-12-08 | Overtime dihapus; Leave jadi menu Izin (URL /izin, label Indonesia, jenis Sakit/Izin/Cuti/Lainnya); admin leave show dibuat; fix approve PUT. Detail Bagian 14 | selesai di zip, belum dites |

## 15. Izin di rekap absensi + view izin glass (2026-12-08)
- Menutup TODO 14.4 (rekap + view glass). Tanpa migrasi/SQL. Izin dibaca dari `leaves` saat tampil (`Leave::approvedMap()`, `Leave::recap()`), tidak ditulis ke `attendances`.
- Tampil di: riwayat sales, halaman absensi hari ini, Team Attendance (index + show), dashboard atasan, Attendance admin (panel + badge), PDF absensi.
- Komponen baru: `attendance-status`, `recap-table`, `leave-status`, `leave-table`, `leave-detail`; form `karyawan/leave/_form`.
- Fix: team show `links()` 500; Team Attendance index hanya tampil sales yang absen; riwayat sales status/kolom/foto salah.
- [ ] Belum dites jalan di Laravel.
- [ ] Potongan payroll: izin lintas bulan dihitung penuh (`sum('days')`) di tiap bulan yang kena.
- [x] FIX payroll izin lintas bulan: `calculateLeaveDeduction` kini hitung hari izin dalam periode saja (`Leave::approvedMap`). Ikut fix: izin yang mencakup sebulan penuh dulu terlewat. Payroll lama perlu generate ulang.

## 16. KOMPONEN GAJI + MENU PENGATURAN GAJI (2026-12-08)
1. Menu admin baru "Gaji" (`/admin/salaries`): per sales/atasan isi gaji pokok, operasional/hari, bonus/bulan, potongan absen/hari, BPJS Kesehatan, BPJS Ketenagakerjaan (nominal rupiah).
2. Rumus: pokok + (operasional x hari check-in) + bonus - (potongan absen x hari absen) - BPJS Kes - BPJS TK.
3. ASUMSI (konfirmasi user): hari absen = Senin-Jumat tanpa check-in, TERMASUK izin/sakit/cuti, hari ini belum dihitung; libur nasional belum dikenali (koreksi manual di slip); BPJS nominal bukan persen.
4. Admin bisa koreksi bonus + hari absen per slip. Generate ulang menimpa koreksi.
5. Menggantikan potongan izin lama (poin lintas bulan di atas tidak relevan lagi). Kolom `leave_deduction*` dipakai sebagai potongan absen.
6. WAJIB jalankan `supabase/06_salary_components.sql` sekali. Payroll lama: generate ulang.
7. BELUM dites jalan di Laravel.

## 17. PERIODE PAYROLL LINTAS BULAN (2026-12-08)
1. Menu Gaji -> "Periode payroll": tanggal mulai 1-28 (setting `payroll_start_day`, default 1). Mulai 25: periode "Mei" = 25 Apr - 24 Mei. Mulai 26: 26 Apr - 25 Mei.
2. Periode dinamai bulan tempat berakhir. Rentang disimpan di slip (`period_start`, `period_end`), slip lama tidak berubah sampai generate ulang.
3. Logika: `PayrollService::periodRange()`. SQL `supabase/07_payroll_period.sql` sekali setelah 06.
4. Ganti tanggal mulai di tengah jalan bisa bikin hari terlewat/dobel pada periode peralihan.
5. BELUM dites jalan di Laravel. Belum dijawab user: sakit/cuti tetap dipotong?

## 18. SAKIT BERSURAT + CUTI TIDAK DIPOTONG (2026-12-08)
1. Keputusan user: cuti tidak dipotong; sakit dengan surat dokter tidak dipotong. Sakit tanpa surat, Izin, Lainnya, alpha = dipotong. Hanya izin approved (`Leave::isPaid()`).
2. Form izin: foto/PDF surat dokter (foto dikecilkan di browser, maks 4MB). Halaman review tampil status potong; atasan/admin cek surat sebelum approve.
3. Tanpa SQL baru. Payroll lama: generate ulang. BELUM dites jalan di Laravel.
4. Belum ada kuota cuti per tahun. Lampiran di bucket public (siapa pun yang punya URL bisa buka).

## 19. MENU GAJI JADI TABEL + PERIODE 25-25 (2026-12-08)
1. Menu Gaji: tabel seperti Users + cari nama/NIK + popup Edit.
2. Periode: field "mulai" + "sampai" (setting `payroll_start_day`, `payroll_end_day`), default 25 - 25 sesuai permintaan user. Mengganti default 1 dan aturan di catatan periode sebelumnya.
3. Karena 25-25: tanggal 25 masuk dua periode (operasional/potongan hari itu dobel). Halaman memberi peringatan; ubah "sampai" jadi 24 bila tidak mau.
4. Mulai 1 = bulan kalender. Tanpa SQL baru. Slip lama: generate ulang. BELUM dites jalan.
5. Menunggu jawaban user: pindahkan lampiran surat dokter ke bucket privat?

## PERIODE FINAL: 26 - 25 (2026-12-08)
- Keputusan user: periode mulai 26 sampai 25 (Mei = 26 April - 25 Mei), tidak ada hari dobel. Default kode kini 26/25; menggantikan default 25-25.
- Bila setting lama sudah tersimpan di DB, ubah di menu Gaji. Generate ulang payroll.

## 20. RINCIAN BIAYA OPERASIONAL (2026-12-08)
1. Menu Gaji -> kolom Operasional: popup per karyawan, tombol cepat (Makan, Sewa Motor, Pulsa, BBM, Parkir, Tol, Lainnya), tipe Per Hari / Bulanan / Tetap, nominal.
2. Per Hari x hari hadir; Bulanan x min(1, hadir / hari kerja Senin-Jumat periode); Tetap utuh (dibayar walau tidak hadir).
3. Slip + PDF tampil rincian per biaya dengan hitungan. Disimpan di slip (`payrolls.operational_items`).
4. Tarif "operasional / hari" lama otomatis jadi satu item Per Hari sampai popup disimpan.
5. SQL `supabase/08_operational_items.sql` sekali setelah 07. Generate ulang payroll. BELUM dites jalan.

## 21. MENU CUTI + SALDO + JENIS CUTI (2026-12-09)
Ringkasan sama dengan bagian "MENU CUTI" di point.md.
- Migrasi `2026_12_09_100000_create_leave_types_and_balances` + SQL `supabase/09_cuti.sql` (sekali, setelah 08). Seed jenis: Cuti Tahunan (12), Cuti Khusus (tanpa batas, wajib lampiran). Backfill `leaves.leave_type_id` untuk `type='annual'`.
- `app/Services/LeaveBalanceService.php`: `workingDays` (Senin-Jumat), `quota` (override `leave_balances` atau default jenis), `days` (per status, tahun = tahun tanggal mulai), `summary` (kartu saldo), `validate` (lintas tahun, hari kerja 0, tumpang tindih, saldo).
- Routes: `karyawan.cuti.*` (index/create/store/show/destroy), `atasan.cuti.*` (index/show/approve/reject), `admin.cuti.*` (index, balances, balances.update, show, approve, reject), `admin.leave-types.*` (CRUD di `/admin/settings/jenis-cuti`).
- Menu Izin: controller 3 role menyaring `type != annual`; validasi `in:sick,unpaid,other`; `show` cuti dialihkan ke `*.cuti.show`; approve/reject izin untuk cuti = 404.
- `Leave::typeLabel()` untuk cuti = nama jenis (rekap, PDF izin ikut). `Leave::IZIN_TYPES` untuk form + filter izin.
- UI mengikuti `design.md` (glass, popup `x-modal`). Belum dites jalan.

## 22. SELURUH UI BAHASA INDONESIA (2026-12-09)
- Locale default `id` (`config/app.php`: `APP_LOCALE`, `APP_FALLBACK_LOCALE`, `APP_FAKER_LOCALE=id_ID`). Tanggal/bulan pakai `translatedFormat()` (Januari, Mei, Agustus, dst) di view, `Payroll`, `SalarySettingController`.
- Teks Inggris di view diganti: Absensi, Log Audit, Manajemen User/Payroll, Pengaturan, Laporan, form User (NIK, Jabatan, Peran, Atasan), Payroll Saya, sidebar, PDF absensi/izin, popup SweetAlert (Berhasil/Gagal/Peringatan, "Ya, hapus!"), picker tanggal glass (bulan + hari Indonesia), halaman login.
- Pesan flash/error service + controller Indonesia: `AttendanceService`, `FaceRecognitionService`, `GpsValidationService`, `UserController`, `PayrollController`, `SettingController`, `OfficeLocationController`, `RoleMiddleware`.
- Folder baru `lang/`: `id.json` (kunci `__()` bawaan Breeze: login, profil, verifikasi email, pagination) + `id/{auth,pagination,passwords,validation}.php` (pesan validasi + nama atribut Indonesia).
- Excel laporan izin: status Disetujui/Menunggu/Ditolak.
- Seeder + `supabase/02_seed.sql`: role Administrator/Atasan/Karyawan, deskripsi setting Indonesia. DB LAMA: nilai `roles.display_name` + `settings.description` tetap Inggris sampai diubah; jalankan SQL di bawah sekali bila mau.
- Dibiarkan: view overtime lama (sudah tanpa route), `welcome.blade.php`, nama kolom/route internal, cap foto (format `d M Y` jam server).
- Perlu: `npm run build` (glass-picker.js berubah) + `php artisan view:clear`. BELUM dites jalan.

```sql
UPDATE roles SET display_name = 'Atasan' WHERE name = 'atasan';
UPDATE roles SET display_name = 'Karyawan' WHERE name = 'karyawan';
UPDATE roles SET display_name = 'Administrator', description = 'Akses penuh ke semua fitur sistem' WHERE name = 'admin';
```

## 23. WAJIB DALAM RADIUS CUSTOMER (2026-12-09)
- Sebelumnya `visit_radius` hanya menandai off-location. Sekarang check-in DAN check-out kunjungan DITOLAK bila jarak ke titik customer > `settings.visit_radius`. Radius 0 = pembatasan mati.
- `VisitService::radiusError()` dipanggil di `start()` + `finish()` sebelum foto disimpan. Pesan: "Anda berjarak X m dari lokasi ... hanya bisa dalam radius R m."
- Customer tanpa titik lokasi: check-in/out ditolak (radius > 0). Di form mulai kunjungan opsi customer tanpa titik disabled "(belum ada titik lokasi)".
- UI: form mulai kunjungan + check-out kunjungan tampil jarak live (hijau dalam radius, merah di luar) setelah ambil GPS. Cek final tetap di server.
- Settings: teks radius diubah. Check-in/out KERJA harian (tanpa customer) tidak kena radius.
- File: `VisitService`, `Karyawan/VisitController` (kirim `$radius`), `karyawan/visits/{create,check-out}.blade.php`, `admin/settings/index.blade.php`. Tanpa SQL baru. BELUM dites jalan.

## 24. KUNJUNGAN LUPA CHECK-OUT (2026-12-09)
Karena check-out kunjungan wajib dalam radius, sales yang sudah pindah tempat butuh jalan keluar. Tanpa pembatasan jumlah.
- **Tutup manual**: halaman `karyawan/visits/{visit}/close` (link "Lupa check-out?" di dashboard + halaman Kunjungan). Isi perkiraan jam selesai (min = check-in, max = sekarang) + alasan (min 5 huruf) + catatan opsional. Tanpa foto, tanpa cek radius. `VisitService::forceClose()` -> `status=done`, `close_type=manual`, `check_out_at`=jam isian, `duration_minutes=NULL`.
- **Tutup otomatis**: check-out kerja TIDAK lagi ditolak bila ada kunjungan berjalan. `AttendanceService::checkOut()` memanggil `VisitService::autoCloseOngoing()` -> `close_type=auto`, `check_out_at` kosong, durasi NULL.
- Durasi kunjungan tertutup paksa tidak dihitung (total durasi rekap tidak ikut).
- Tampilan: badge "Lupa check-out" / "Ditutup otomatis" (daftar karyawan + manage atasan/admin + detail dengan kotak alasan). Rekap per sales ada kolom "Lupa check-out"; ranking dashboard atasan tampil "N lupa check-out".
- DB: kolom `visits.close_type varchar(10)` + `close_reason text`. Migration `2026_12_09_140000_add_close_type_to_visits`; SQL `supabase/10_visit_lupa_checkout.sql` JALANKAN SEKALI.
- Audit log: `visit_force_close`, `visit_auto_close`. BELUM dites jalan.

## 25. LAPORAN RUTE HARIAN (2026-12-09)
Satu hari satu sales: check-in kerja (A) -> kunjungan 1..n -> check-out kerja. Peta + rincian per titik + total + PDF.
- Halaman: `/{admin|atasan|karyawan}/visits/route-report` (`?user_id=&date=`), nama route `*.visits.route-report`. Controller tunggal `VisitRouteReportController` (role dari prefix route). Admin = semua sales, atasan = bawahan langsung (selain itu 403), karyawan = diri sendiri. `&format=pdf` unduh PDF landscape (`reports/route-pdf`).
- Link masuk: tombol "Laporan rute rinci" di bawah peta rute halaman Kunjungan karyawan + halaman kelola admin/atasan (saat filter sales + tanggal).
- `App\Services\DailyRouteReport::build()`: jarak per ruas = jarak jalan OSRM dari SERVER (satu request `/route/v1/driving/{lng,lat;...}?overview=false`, ambil `legs[]` distance + duration). Hasil di-cache 30 hari per kumpulan koordinat (Cache `database`, gagal cache diabaikan). OSRM gagal/timeout = garis lurus x `OSRM_FALLBACK_FACTOR` (1.3), ditandai "(est.)".
- Config `services.osrm`: env `OSRM_URL` (default server demo publik, fair use, tidak dijamin), `OSRM_TIMEOUT` (6 dtk), `OSRM_FALLBACK_FACTOR`. Produksi sebaiknya OSRM sendiri.
- Kolom: tiba, selesai, di lokasi (durasi), jarak dari titik sebelumnya, tempuh nyata (selesai titik sebelumnya -> tiba), est. mobil (durasi OSRM, tanpa macet). Ringkasan: kunjungan, total km, waktu di lokasi, waktu perjalanan, total di lapangan.
- Kunjungan lupa check-out / auto-close: waktu di lokasi + tempuh dari/ke titik itu tidak dihitung; jarak tetap dihitung. Tanpa DB baru. BELUM dites jalan (cek OSRM dari hosting).

## Bagian 23. Cuti tanpa lampiran, picker tahun, dropdown seragam (2026-12-09)
- Cuti: tanpa upload dokumen (form, `Karyawan/CutiController`, Settings Jenis Cuti tanpa "Wajib lampiran"). Kolom DB `leave_types.requires_attachment` + `leaves.attachment` dibiarkan.
- Picker tahun: `<input type="text" data-year name="year">` di `glass-picker.js` (nilai YYYY). Dipakai di Cuti sales, Cuti Tim atasan, Saldo Cuti admin. Dicatat di `design.md` Bagian 3.
- Dropdown seragam glass: `data-native` dibuang di Jenis cuti + Tipe biaya (Gaji); `datetime-local` tutup kunjungan diganti `end_date` + `end_time`; select/date legacy jadi `glass-input w-full`.
- Tanpa SQL baru. Wajib `npm run build` + `php artisan view:clear`. Belum dites jalan. Detail `point.md`.

## Bagian 24. Pin peta beda warna per sales (2026-12-09)
- Visits admin/atasan: tanggal tanpa sales = peta semua sales (`RouteBuilder::forDayMany`), warna pin per sales + legend chip. Satu sales = peta rute lama. JS `pin(label,type,color)`, CSS `.gm-ring`. Tanpa SQL. Wajib `npm run build`. Detail `point.md`.

## Bagian 25. Kunjungan sales: kartu check-in dihapus + filter rentang (2026-12-09)
- `karyawan/visits/index`: kartu check-in kerja dihapus; filter Dari/Sampai + Customer/Tujuan/Status/Catatan; peta rentang = pin tanpa garis (`RouteBuilder::forVisits`, `x-route-map :line=false`). Tanpa SQL. Detail `point.md`.

## Bagian 26. Kompatibilitas Safari (2026-12-09)
- Fix: font input 16px layar sentuh, 100dvh, localStorage try/catch, `video.play()` kamera. Detail + catatan browser dalam aplikasi di `point.md`. Tanpa SQL.

## Bagian 27. Check-in kerja pilih customer pertama (2026-12-09)
- Dropdown `first_customer_id` di check-in kerja; sukses -> redirect ke `karyawan.visits.create?customer=ID`. Tanpa DB/SQL. Detail `point.md`.

## Bagian 28. Klaim BBM + kendaraan + atasan kunjungan (2026-12-10)
- **Klaim BBM** (audit/monitoring saja, TIDAK masuk payroll; item operasional BBM di menu Gaji tidak disentuh). Sales + atasan klaim, admin ACC.
- Tabel baru `vehicles` (plat, merk, jenis BBM, km/liter, `user_id` pemakai, aktif) + `fuel_claims` (tanggal nota, jenis BBM, liter, total, odometer, `full_tank`, `receipt_photo`, status pending/approved/rejected, reviewer, catatan). **WAJIB jalankan `supabase/11_bbm.sql` SEKALI setelah 10** (atau `php artisan migrate`, file `2026_12_10_100000_create_fuel_tables.php`).
- Rute: sales `karyawan.bbm.*`, atasan `atasan.saya.bbm.*` (controller sama `Karyawan/FuelClaimController`, nama rute lewat helper `my_route_name()` di `app/Support/helpers.php`, dimuat di `AppServiceProvider::register`). Admin `admin.bbm.*` (index, audit, show, approve, reject, tolerance) + `admin.vehicles.*`.
- Audit: `FuelAuditService`. Km resmi = selisih odometer antar klaim disetujui (satu kendaraan). Km GPS = jarak jalan (OSRM via `DailyRouteReport`, cache 30 hari per hari lampau) hari (klaim sebelumnya, klaim ini], pembanding saja. Liter wajar = km odometer / km-per-liter. Flag merah: liter nota > wajar + toleransi, odometer < km GPS. Kuning: odometer > km GPS + toleransi (kemungkinan pakai pribadi), liter terlalu sedikit, tanpa data GPS. Toleransi setting `fuel_tolerance_pct` (default 20, diubah di halaman Audit).
- **Atasan kunjungan**: grup rute baru `atasan.saya.*` (absensi, kunjungan, BBM) memakai controller sales yang sama. Atasan HANYA boleh mengunjungi customer milik sales bawahannya (`Customer::scopeVisitableBy`, dicek lagi di `VisitService::start`). Pool, customer atasan lain, dan customer sales tanpa supervisor tidak muncul / ditolak. Laporan rute atasan sendiri: `atasan.saya.visits.route-report` (`VisitRouteReportController`). Menu atasan baru: Absensi Saya, Kunjungan Saya, Klaim BBM. "Absensi Tim" + "Kunjungan Tim" tetap hanya bawahan.
- Efek samping: atasan kini bisa check-in kerja, jadi payroll atasan (operasional per hari hadir, potongan hari absen) ikut data absensi mereka.
- File baru: `Models/{Vehicle,FuelClaim}`, `Services/FuelAuditService`, `Admin/{FuelClaimController,VehicleController}`, `Karyawan/FuelClaimController`, view `karyawan/bbm/*`, `admin/bbm/*`, komponen `bbm-tabs`, `fuel-flags`. Diubah: `Customer`, `VisitService`, `Karyawan/{Attendance,Visit}Controller` + view absensi/kunjungan (rute `my_route_name`), `VisitRouteReportController`, `visits/route-report`, 3 sidebar, `routes/web.php`.
- BELUM dites jalan di Laravel (hanya `php -l` + cek keseimbangan Blade). Detail + checklist tes di `point.md`.
- Susulan 2026-12-10: dropdown pegawai admin (Kunjungan, Absensi, Laporan rute) kini karyawan + atasan, jadi kunjungan/rute/absensi atasan bisa difilter admin. Dashboard insights admin tetap hanya sales (KPI "hadir x / total sales" tidak berubah). Tanpa SQL.

## Bagian 29. Alamat tambahan customer (2026-12-10)
- Satu customer bisa banyak alamat. Alamat utama tetap di `customers`; tambahan di tabel baru `customer_addresses` (`label`, `address`, wilayah, `latitude`/`longitude`, `notes`, `is_active`; FK `customer_id` cascade). Kunjungan simpan `visits.customer_address_id` (NULL = utama, FK set null). **WAJIB jalankan `supabase/14_alamat_customer.sql` SEKALI setelah 13** (atau `php artisan migrate`, file `2026_12_10_160000_create_customer_addresses.php`).
- Rute: `admin.customers.addresses.*` + `karyawan.customers.addresses.*` (create, store, edit, update, destroy; nested + scoped) ke `CustomerAddressController`. Peran dibaca dari awalan nama rute. Sales hanya customer miliknya/pool; admin semua; atasan read-only (halaman show customer menampilkan daftar + peta).
- Logika titik: `Customer::visitPlaces()` (utama + tambahan aktif, bentuk `[id,label,address,lat,lng]`), `Customer::placeFor($id)`, `Visit::place()`, `Visit::place_label`. `VisitService::start()` validasi alamat milik customer + aktif; radius/jarak/cap foto pakai titik terpilih (`distanceToPlace`, `radiusError`). `finish()` pakai titik yang tersimpan di kunjungan.
- UI: `customers/address-form`, `customers/_addresses` (daftar + peta semua titik, dipakai 3 halaman show), dropdown "Alamat yang dikunjungi" di `karyawan/visits/create` (hanya bila >1 alamat), badge "+N alamat lain" di daftar customer, detail kunjungan tampil alamat.
- Alamat yang sudah punya kunjungan tidak bisa dihapus (nonaktifkan). Tanpa batas jumlah alamat.
- CATATAN: catatan sesi sebelumnya bilang model/SQL/controller/route alamat "sudah jadi", tetapi tidak ada di zip `absensi_sales-bbm`; dibuat ulang di sini. Jangan gabung dengan versi lain tanpa cek bentrok nama tabel.
- Tanpa npm build. `php artisan view:clear`. `php -l` lolos; BELUM dites jalan. Detail + checklist tes di `point.md`.

## Bagian 30. Pencarian di dropdown glass (2026-12-10)
- `resources/js/glass-select.js`: select dengan >= 8 opsi (`SEARCH_MIN`) otomatis punya kolom cari (`.gs-search`, sticky di panel). `data-search` paksa, `data-no-search` matikan. Dipakai wilayah (provinsi/kab/kota/kecamatan) tanpa ubah view. Keyboard panah/Enter/Esc, fokus otomatis hanya `pointer: fine`.
- CSS `.gs-searchbar`, `.gs-search`, `.gs-empty` di `resources/css/app.css`; `design.md` Bagian 3 diperbarui.
- WAJIB `npm run build`. Tanpa SQL. Belum dites browser. Detail + tes di `point.md`.

