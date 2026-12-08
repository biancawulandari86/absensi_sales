# point.md — catatan lanjut (bisa dibawa ke akun lain)

Terakhir diupdate: 2026-12-08 (lembur dihapus, leave jadi Izin)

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

## JAM KERJA DIHAPUS + PAYROLL PER USER (2026-12-08) — baru
1. Jam kerja sales fleksibel -> Settings TIDAK punya lagi Work Hours (`work_start_time`, `work_end_time`, `late_tolerance`). `AttendanceService`: `late_duration` + `early_leave_duration` selalu 0 (kolom tetap ada, badge telat di view tidak pernah muncul).
2. Payroll tidak lagi global. Section Payroll Settings dihapus dari Settings. Tarif jadi kolom per user di `users`: `overtime_rate_per_hour`, `leave_deduction_per_day` (default 0). Admin isi di Users (Add popup, Edit, tampil di Show). Berlaku sales DAN atasan.
3. Denda telat/pulang cepat DIHAPUS dari payroll (tanpa jam kerja tidak ada acuan). Kolom `payrolls.late_penalty`/`early_leave_penalty` tetap, isi 0.
4. `PayrollController::generate` tanpa pilih user kini = semua karyawan + atasan (sebelumnya karyawan saja).
5. Migrasi baru `2026_12_08_100000_add_payroll_rates_to_users` + SQL `supabase/04_payroll_per_user.sql` (JALANKAN SEKALI di SQL Editor setelah 03). Salin nilai global lama ke semua user, lalu hapus 6 setting lama.
6. `SettingSeeder` + `supabase/02_seed.sql` tidak lagi isi 6 setting itu. Detail `handover.md` bagian 13.
7. BELUM dites jalan (sandbox tanpa PHP). Tes: Settings tanpa Work Hours/Payroll; Users popup + Edit ada 2 field baru; check-in tanpa badge telat; generate payroll 2 user tarif beda -> total beda.
8. Base salary SUDAH per user dari awal (`users.base_salary`).

## OVERTIME DIHAPUS + LEAVE JADI IZIN (2026-12-08) — baru
1. Fitur Overtime DIHAPUS total (controller 3 role, model `Overtime`, view, route, laporan overtime, kartu dashboard, tarif lembur per user, bonus lembur di payroll/slip). Tabel `overtimes` di DB DIBIARKAN (data aman).
2. Leave diganti menu **Izin / tidak masuk**. Tabel + model + nama route tetap `leaves.*` (internal), URL jadi `/izin` (karyawan, atasan, admin), label UI Indonesia: Izin (karyawan/admin), Izin Tim (atasan). Alur sama: sales ajukan (tanggal, jenis, alasan, lampiran), atasan/admin approve/reject.
3. Jenis izin (`Leave::TYPES`, nilai DB enum lama dipertahankan, cuma label): `sick`=Sakit, `unpaid`=Izin, `annual`=Cuti, `other`=Lainnya. Tanpa ubah CHECK constraint.
4. Potongan payroll per hari izin approved = `users.leave_deduction_per_day` (label Potongan Izin), berlaku semua jenis izin.
5. Halaman `admin/leaves/show` yang tadinya HILANG (klik View = 500) kini dibuat. Bug form approve/reject: `@method('PUT')` ke route POST dibuang (admin + atasan). `ApprovalController` atasan tadinya kirim variabel salah ke view, diperbaiki (hanya izin).
6. Migrasi `2026_12_08_120000_drop_overtime_rate_from_users` + SQL `supabase/05_drop_overtime.sql` (JALANKAN SEKALI setelah 04): buang kolom `users.overtime_rate_per_hour`.
7. BELUM dites jalan (sandbox tanpa PHP). Hanya cek keseimbangan Blade/PHP + semua nama route di view ada. Tes: sales ajukan izin -> atasan approve -> generate payroll potongan; admin klik View izin; menu tanpa Overtime; Users form tanpa Overtime Rate.
8. Detail `handover.md` bagian 14.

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
- Setelah absen sukses di HP: `APP_DEBUG` kembalikan false.
- Konversi halaman lama ke class `glass-*`, hapus compat bertahap. Tes visual semua halaman.

## Keputusan tetap
- Font Outfit. Dark default, toggle `localStorage.darkMode`. Aksen `#4a90e2`. Tailwind `darkMode: 'class'`.
- Sidebar notch (desktop), drawer (mobile). PDF dan `welcome.blade.php` tidak diubah.

## Login redesign (2026-12-07)
- Login diganti sesuai zip `stitch_website_ui_kit_design__1_`: halaman mandiri, dark terkunci, kartu glass, tombol pill putih, tombol mata password.
- File: `resources/views/auth/login.blade.php` (tulis ulang), `resources/css/app.css` (blok `Halaman Login`), `design.md` Bagian 6, `handover.md` Bagian 12.
- Halaman auth lain tidak diubah (masih `guest-layout`). Tinggal tes jalan di Laravel; ubah juga bila mau seragam.

## IZIN DI REKAP + VIEW IZIN GLASS (2026-12-08) — selesai di kode
1. Hari izin approved tampil "Izin: jenis" di riwayat sales, absensi hari ini, Team Attendance, dashboard atasan, Attendance admin, PDF absensi. Dibaca dari `leaves`, tanpa migrasi/SQL.
2. Semua view izin (sales/atasan/admin/approvals) sudah glass.
3. Fix: team show error 500, Team Attendance kini tampil semua sales, riwayat sales (status/kolom/foto).
4. BELUM dites jalan di Laravel. Tes: ajukan izin -> approve -> cek rekap; tolak tanpa catatan = error; hapus izin pending; cetak PDF.
5. FIX payroll izin lintas bulan: hanya hari dalam periode yang dipotong (`PayrollService::calculateLeaveDeduction`). Generate ulang payroll lama yang kena. Belum dites jalan. Tes: izin 30 Nov-2 Des -> Nov 1 hari, Des 2 hari. Detail `handover.md` bagian 15.

## KOMPONEN GAJI + MENU PENGATURAN GAJI (2026-12-08)
1. Menu admin baru "Gaji" (`/admin/salaries`): per sales/atasan isi gaji pokok, operasional/hari, bonus/bulan, potongan absen/hari, BPJS Kesehatan, BPJS Ketenagakerjaan (nominal rupiah).
2. Rumus: pokok + (operasional x hari check-in) + bonus - (potongan absen x hari absen) - BPJS Kes - BPJS TK.
3. ASUMSI (konfirmasi user): hari absen = Senin-Jumat tanpa check-in, TERMASUK izin/sakit/cuti, hari ini belum dihitung; libur nasional belum dikenali (koreksi manual di slip); BPJS nominal bukan persen.
4. Admin bisa koreksi bonus + hari absen per slip. Generate ulang menimpa koreksi.
5. Menggantikan potongan izin lama (poin lintas bulan di atas tidak relevan lagi). Kolom `leave_deduction*` dipakai sebagai potongan absen.
6. WAJIB jalankan `supabase/06_salary_components.sql` sekali. Payroll lama: generate ulang.
7. BELUM dites jalan di Laravel.

## PERIODE PAYROLL LINTAS BULAN (2026-12-08)
1. Menu Gaji -> "Periode payroll": tanggal mulai 1-28 (setting `payroll_start_day`, default 1). Mulai 25: periode "Mei" = 25 Apr - 24 Mei. Mulai 26: 26 Apr - 25 Mei.
2. Periode dinamai bulan tempat berakhir. Rentang disimpan di slip (`period_start`, `period_end`), slip lama tidak berubah sampai generate ulang.
3. Logika: `PayrollService::periodRange()`. SQL `supabase/07_payroll_period.sql` sekali setelah 06.
4. Ganti tanggal mulai di tengah jalan bisa bikin hari terlewat/dobel pada periode peralihan.
5. BELUM dites jalan di Laravel. Belum dijawab user: sakit/cuti tetap dipotong?

## SAKIT BERSURAT + CUTI TIDAK DIPOTONG (2026-12-08)
1. Keputusan user: cuti tidak dipotong; sakit dengan surat dokter tidak dipotong. Sakit tanpa surat, Izin, Lainnya, alpha = dipotong. Hanya izin approved (`Leave::isPaid()`).
2. Form izin: foto/PDF surat dokter (foto dikecilkan di browser, maks 4MB). Halaman review tampil status potong; atasan/admin cek surat sebelum approve.
3. Tanpa SQL baru. Payroll lama: generate ulang. BELUM dites jalan di Laravel.
4. Belum ada kuota cuti per tahun. Lampiran di bucket public (siapa pun yang punya URL bisa buka).

## MENU GAJI JADI TABEL + PERIODE 25-25 (2026-12-08)
1. Menu Gaji: tabel seperti Users + cari nama/NIK + popup Edit.
2. Periode: field "mulai" + "sampai" (setting `payroll_start_day`, `payroll_end_day`), default 25 - 25 sesuai permintaan user. Mengganti default 1 dan aturan di catatan periode sebelumnya.
3. Karena 25-25: tanggal 25 masuk dua periode (operasional/potongan hari itu dobel). Halaman memberi peringatan; ubah "sampai" jadi 24 bila tidak mau.
4. Mulai 1 = bulan kalender. Tanpa SQL baru. Slip lama: generate ulang. BELUM dites jalan.
5. Menunggu jawaban user: pindahkan lampiran surat dokter ke bucket privat?

## PERIODE FINAL: 26 - 25 (2026-12-08)
- Keputusan user: periode mulai 26 sampai 25 (Mei = 26 April - 25 Mei), tidak ada hari dobel. Default kode kini 26/25; menggantikan default 25-25.
- Bila setting lama sudah tersimpan di DB, ubah di menu Gaji. Generate ulang payroll.

## RINCIAN BIAYA OPERASIONAL (2026-12-08)
1. Menu Gaji -> kolom Operasional: popup per karyawan, tombol cepat (Makan, Sewa Motor, Pulsa, BBM, Parkir, Tol, Lainnya), tipe Per Hari / Bulanan / Tetap, nominal.
2. Per Hari x hari hadir; Bulanan x min(1, hadir / hari kerja Senin-Jumat periode); Tetap utuh (dibayar walau tidak hadir).
3. Slip + PDF tampil rincian per biaya dengan hitungan. Disimpan di slip (`payrolls.operational_items`).
4. Tarif "operasional / hari" lama otomatis jadi satu item Per Hari sampai popup disimpan.
5. SQL `supabase/08_operational_items.sql` sekali setelah 07. Generate ulang payroll. BELUM dites jalan.
