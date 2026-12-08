# point.md — catatan lanjut (bisa dibawa ke akun lain)

Terakhir diupdate: 2026-12-07 (redesign login pakai zip stitch)

## Konteks project
Laravel 12 (Blade + Alpine + Tailwind 3 + Vite + Leaflet), absensi SALES (GPS + foto bercap timestamp + kunjungan customer + peta rute), role admin/atasan/karyawan (karyawan = sales). Deploy: GitHub -> Vercel (`vercel-php`) + Supabase (Postgres + Storage). Detail deploy `handover.md` bagian 1-7; pivot sales bagian 9.

## Aturan kerja
- Semua UI baru/ubahan WAJIB ikut `design.md` (Liquid Glass; bagian 5 = peta + kamera). Ubah `design.md` dulu kalau desain berubah.
- Perubahan dicatat di `handover.md` (Bagian 7 log, 8 redesign, 9 pivot sales).
- Catat poin penting di `point.md` ini, terutama sebelum limit token.

## Sudah dikerjakan (ringkas lama)
1. Deploy prep Vercel + Supabase, QR dihapus, disk `supabase` REST, SQL di `supabase/`.
2. Redesign UI Liquid Glass (`design.md`), dropdown/picker glass, portal ke body, chip aksi, popup Add User, filter Leave/Overtime.
3. Fix 500 absen: `boolean = integer` (PgsqlConnection) + hardening AttendanceService. `APP_DEBUG=true` sementara; kembalikan false setelah stabil.

## PIVOT SALES (2026-12-07) — baru
1. Lokasi kantor DIHAPUS (model, controller, seeder, route, setting `gps_radius`). Tidak ada validasi radius kantor.
2. Check-in/out kerja harian (`attendances`) + check-in/out kunjungan per customer (`visits`). Kunjungan wajib setelah check-in kerja; satu kunjungan berjalan; check-out kerja ditolak bila ada kunjungan berjalan.
3. Foto: kamera live saja, server cap timestamp (jam SERVER) + koordinat + nama + alamat + customer ke piksel (GD, `PhotoStampService`), SHA-256 disimpan. Cadangan cap browser bila GD tidak ada. Nama file acak.
4. Customers (milik sales, `user_id` NULL = pool). Form dengan peta pilih titik (klik/geser pin, cari alamat, lokasi saya).
5. Leaflet: rute harian A,B,C (garis lurus -> rute jalan OSRM), peta A->B saat mulai kunjungan (jarak + buka Google Maps), peta detail kunjungan, peta rute di Admin/Atasan Visits (pilih sales + tanggal) dan Admin Attendance detail.
6. `settings.visit_radius` (default 300 m) hanya menandai off-location, tidak menolak.
7. Role tidak diganti nama.
8. Bug lama ikut fix: admin attendance show (kolom salah), dropdown Employee + status filter Attendance admin.

## Cara deploy pivot
1. Supabase SQL Editor: jalankan `supabase/03_sales.sql` SEKALI (DB baru: 01 + 02 + 03).
2. Commit termasuk `package.json` + `package-lock.json` (dependency `leaflet`), push, Vercel redeploy.
3. Tes: login sales -> Customers (tambah + titik) -> Attendance check-in -> Visits -> Mulai Kunjungan -> check-out kunjungan -> cek peta rute.

## ATASAN SCOPE (2026-12-07) — baru
1. Scope per atasan = `users.supervisor_id`; admin atur di Users -> Supervisor. Tiap atasan hanya lihat sales bawahannya.
2. Menu baru atasan: Team Customers (read-only; customer milik bawahan saja, pool + atasan lain tidak tampil, URL langsung = 403). Controller `Atasan/CustomerController`, view `atasan/customers/*`.
3. Rekap kunjungan per sales (kartu di Visits admin + Team Visits atasan), ikut filter. `Visit::summaryPerUser()` (Postgres only).
4. Tanpa migrasi/SQL baru. Detail `handover.md` bagian 10.
5. BELUM dites jalan (sandbox tanpa PHP). Tes 2 atasan beda sales.
6. Berikutnya: laporan PDF/Excel kunjungan per sales, widget dashboard atasan, sales tanpa supervisor tidak terlihat atasan.

## DASHBOARD INSIGHTS (2026-12-07) — baru
1. Admin + Atasan dashboard: komponen `x-visit-insights` = filter Minggu/Bulan (+ panah periode), KPI kunjungan, ranking kunjungan terbanyak per sales, kalender 1 bulan heatmap (klik tanggal/sales -> Visits terfilter).
2. Service `DashboardInsights` (Postgres only). Dashboard atasan ditulis ulang glass. Detail `handover.md` bagian 11.
3. BELUM dites jalan (sandbox tanpa PHP). Dashboard karyawan masih kelas lama.

## FIX TILE PETA (2026-12-07)
1. Tile CARTO publik kini tampil "API KEY REQUIRED". Ganti ke OSM standar (`resources/js/route-map.js`), dark mode = filter CSS `.gm-tiles` (`resources/css/app.css`). Opsional `VITE_MAP_TILE_URL`.
2. Rebuild `npm run build`, commit `public/build` bila dipakai, push.

## FIX UPLOAD FOTO (2026-12-07)
1. Error check-in `UnableToWriteFile ... headers must have required property 'authorization'` = key Supabase format baru (`sb_secret_...`) tidak dikirim Bearer. `SupabaseStorageAdapter::http()` kini selalu kirim `apikey` + `Authorization: Bearer`.
2. Vercel env wajib: `SUPABASE_PROJECT_REF`, `SUPABASE_SERVICE_KEY` (service_role/secret, BUKAN anon/publishable), `SUPABASE_S3_BUCKET=absensi`. Bucket `absensi` harus ada.

## Belum / berikutnya
- SEMUA fitur pivot BELUM dites jalan (sandbox tanpa composer install). Hanya `php -l`, cek direktif Blade, tes GD stamp + Geo, `npm run build` lolos. Prioritas tes: kamera + GPS di HP, simpan foto ke Supabase, peta tampil, `03_sales.sql` jalan tanpa error.
- Cek GD aktif di `vercel-php` (cap server vs cadangan browser).
- Face recognition dummy acak masih aktif untuk absen kerja (setting `face_recognition_enabled`); pertimbangkan matikan.
- Customer: admin SUDAH bisa tambah/edit/hapus/pindah pemilik (2026-12-07, form `resources/views/customers/_form`). Tinggal import CSV. Laporan PDF/Excel + payroll belum pakai data kunjungan (target/insentif).
- OSRM + tile OSM publik: cek ketentuan bila trafik besar; produksi pakai OSRM sendiri + provider tile (set `VITE_MAP_TILE_URL`).
- Fix dari catatan lama: view `admin/leaves/show` dan `admin/overtimes/show` belum ada (klik View = 500).
- Setelah absen sukses di HP: `APP_DEBUG` kembalikan false.
- Konversi halaman lama ke class `glass-*`, hapus compat bertahap. Tes visual semua halaman.

## Keputusan tetap
- Font Outfit. Dark default, toggle `localStorage.darkMode`. Aksen `#4a90e2`. Tailwind `darkMode: 'class'`.
- Sidebar notch (desktop), drawer (mobile). PDF dan `welcome.blade.php` tidak diubah.

## Login redesign (2026-12-07)
- Login diganti sesuai zip `stitch_website_ui_kit_design__1_`: halaman mandiri, dark terkunci, kartu glass, tombol pill putih, tombol mata password.
- File: `resources/views/auth/login.blade.php` (tulis ulang), `resources/css/app.css` (blok `Halaman Login`), `design.md` Bagian 6, `handover.md` Bagian 12.
- Halaman auth lain tidak diubah (masih `guest-layout`). Tinggal tes jalan di Laravel; ubah juga bila mau seragam.
