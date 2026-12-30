# point.md — catatan lanjut (bisa dibawa ke akun lain)

Terakhir diupdate: 2026-12-29 (rombak UI)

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
- Sidebar notch (desktop), tab bar bawah (mobile). PDF dan `welcome.blade.php` tidak diubah.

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

## MENU CUTI + SALDO + JENIS CUTI (2026-12-09)
1. Menu baru Cuti (sales: Cuti, atasan: Cuti Tim, admin: Cuti). Sales lihat kartu saldo per jenis + riwayat pengajuan + ajukan. Atasan (bawahan saja) atau admin approve/reject. URL `/karyawan/cuti`, `/atasan/cuti`, `/admin/cuti`.
2. Admin: tab Pengajuan | Saldo Cuti. Saldo Cuti = tabel semua sales, tombol "Atur kuota" per sales per tahun (kosong = pakai kuota bawaan jenis).
3. Settings punya tab: Umum | Jenis Cuti (`/admin/settings/jenis-cuti`). CRUD jenis cuti: nama, kuota/tahun (kosong = tanpa batas), wajib lampiran, aktif. Seed: Cuti Tahunan 12 hari, Cuti Khusus (tanpa batas, wajib lampiran). Jenis yang sudah dipakai tidak bisa dihapus, nonaktifkan.
4. Data: cuti tetap baris `leaves` dengan `type='annual'` + kolom baru `leaves.leave_type_id`. Tabel baru `leave_types`, `leave_balances` (override kuota per user/jenis/tahun). Cuti lama otomatis jadi Cuti Tahunan.
5. Menu Izin sekarang TANPA cuti (Sakit, Izin, Lainnya; `Leave::IZIN_TYPES`). Link lama ke cuti dialihkan ke halaman cuti. Payroll tidak berubah: cuti tetap tidak dipotong.
6. Aturan (ASUMSI, konfirmasi user): hari cuti = Senin-Jumat saja, libur nasional belum dikenali; saldo dihitung per tahun tanggal mulai; pengajuan lintas tahun ditolak (pisah dua); saldo = kuota - disetujui - menunggu; bertumpuk dengan cuti lain ditolak; approve dicek ulang saldo (hanya disetujui). Tanpa carry-over tahun lalu.
7. File: `LeaveBalanceService`, `LeaveType`, `LeaveBalance`, controller `{Karyawan,Atasan,Admin}/CutiController` + `Admin/LeaveTypeController`, view `*/cuti/*`, `admin/settings/leave-types`, komponen `cuti-balances`, `cuti-table`, `cuti-tabs`, `settings-tabs`.
8. WAJIB jalankan `supabase/09_cuti.sql` sekali setelah 08 (atau `php artisan migrate`). BELUM dites jalan (sandbox tanpa PHP; hanya cek keseimbangan kurung + Blade). Tes: admin tambah jenis; sales ajukan 2 jenis; saldo turun; atasan approve; ajukan melebihi saldo = error; admin atur kuota; klik izin lama annual = redirect ke cuti.
9. Berikutnya (belum): carry-over saldo, laporan PDF cuti per sales, libur nasional, widget saldo di dashboard sales.

## GAJI JUGA DI SETTINGS (2026-12-09)
1. Settings tab: Umum | Jenis Cuti | Gaji. Tab Gaji = halaman Pengaturan Gaji yang sama (`/admin/salaries`), bukan salinan. Menu sidebar Gaji tetap ada.
2. Tanpa SQL baru. BELUM dites jalan.

## PAYROLL MANAGEMENT: SEARCH + FILTER (2026-12-09)
1. Admin Payrolls: cari nama/NIK, periode, role (Sales/Atasan), urut (nama, total tertinggi/terendah). Server-side, ikut paginasi. Kartu ringkasan tetap per periode (tidak ikut filter).
2. View ditulis ulang glass (popup Generate pakai `x-modal`). Tanpa SQL baru. BELUM dites jalan.

## PIN PETA GAYA GMAPS (2026-12-09)
1. Pin peta kini tetesan air (SVG) seperti Google Maps, ujung bawah = titik lokasi, huruf A/B/C di dalam. Warna: start hijau, kunjungan biru, off-location merah, check-out ungu. File: `resources/js/route-map.js` (`pin()`), `resources/css/app.css` (blok `.gm-pin`).
2. WAJIB `npm run build` ulang (+ commit `public/build` bila dipakai) agar tampil. Belum dites visual.

## DASHBOARD ADMIN DIRAPIKAN (2026-12-09)
1. Dihapus (tidak berguna sejak jam kerja dihilangkan): grafik "Last 7 Days Attendance" (bar 0/1 + badge late), "Recent Check-ins" (badge Late/On Time), kartu "Today's Attendance late", kartu Total Employees.
2. Diganti: kartu Hadir hari ini (x / total sales + sedang kunjungan), Belum check-in (+ izin/cuti hari ini), Menunggu persetujuan (izin + cuti, klik ke daftar pending), Payroll bulan ini.
3. Panel baru "Status sales hari ini": tiap sales = Sedang kunjungan (nama customer) / Bekerja / Belum check-in / Izin-cuti / Selesai, jam masuk. Panel "Perlu persetujuan": 6 pengajuan izin/cuti tertua + link Review.
4. Aksi cepat: Tambah Karyawan, Generate Payroll, Saldo Cuti, Laporan. `x-visit-insights` tetap.
5. File: `Admin/DashboardController`, `admin/dashboard.blade.php`. Tanpa SQL baru. BELUM dites jalan. Dashboard atasan + karyawan belum disamakan.

## DASHBOARD ATASAN + SALES DIRAPIKAN (2026-12-09)
1. Atasan: kartu Tim saya, Hadir hari ini, Belum check-in (+ izin/cuti), Menunggu persetujuan (izin + cuti). Dihapus: kartu Terlambat, tabel absensi lama, hitung "absent" yang salah. Panel Status tim hari ini + Perlu persetujuan (izin + cuti, link ke halaman review yang benar).
2. Sales: kartu status hari ini + tombol aksi berikutnya (Check-in / Mulai kunjungan / Check-out kunjungan / Check-out kerja); kartu Hadir bulan ini, Kunjungan (hari ini + bulan), Sisa cuti per jenis, Pengajuan menunggu; riwayat 7 hari (masuk, pulang, jumlah kunjungan). Dihapus: kartu/badge telat + on time. Semua glass.
3. Logika status sales dipusatkan di `DashboardInsights::todayStatus()` (dipakai admin + atasan) + komponen `x-team-status`.
4. Tanpa SQL baru. BELUM dites jalan.

## SIDEBAR GAJI DIHAPUS (2026-12-09, ulang di repo terbaru)
1. Menu Gaji (tooltip "Pengaturan Gaji") dihapus dari `resources/views/layouts/sidebar/admin.blade.php`. Pengaturan Gaji hanya lewat Settings -> tab Gaji (`/admin/salaries`, `x-settings-tabs`).
2. Ikon Settings aktif juga di `admin.salaries.*` (selain `admin.settings.*`, `admin.leave-types.*`).
3. Tanpa SQL baru. Setelah deploy: `php artisan view:clear`. BELUM dites jalan.

## REPORTS JADI TABEL (2026-12-09)
1. Admin Reports (`/admin/reports`) kini tabel glass, hasil langsung tampil (tanpa wajib download). Tab: Absensi | Izin / Cuti (`?type=attendance|leave`). Filter: Dari, Sampai (default awal bulan s/d hari ini), Karyawan, Status (khusus Izin). Paginasi 25/halaman, kartu ringkasan (total, hadir, izin / total, approved, pending, rejected).
2. Tombol Download PDF + Download Excel di atas tabel, ikut filter aktif. Route `admin.reports.attendance` + `admin.reports.leave` sekarang GET + POST (query: start_date, end_date, user_id, status, format).
3. Excel sekarang jalan (sebelumnya "coming soon"): `app/Exports/ReportExport.php` (maatwebsite/excel, FromArray + WithHeadings).
4. Laporan izin: query diganti ke overlap rentang tanggal (sebelumnya hanya yang mulai/selesai di dalam rentang), ikut cuti. Absensi: izin approved tanpa absen tetap ikut baris.
5. File: `Admin/ReportController`, `admin/reports/index.blade.php`, `Exports/ReportExport`, `routes/web.php`. Tanpa SQL baru. BELUM dites jalan (sandbox tanpa PHP).
6. PDF tetap opsional (tombol Download PDF, tabel di halaman jadi tampilan utama). Kolom "Late" di PDF absensi SENGAJA dibiarkan, tidak dibuang (permintaan user).
7. Laporan atasan: menu sidebar "Laporan Tim" (`/atasan/reports`, `atasan.reports.index|attendance|leave`). `Atasan\ReportController` extends Admin, hanya bawahan langsung (`supervisor_id`); karyawan di luar tim diabaikan (hasil kosong). Route lama `reports.team-attendance` diganti. View dipakai bersama: `admin/reports/index.blade.php` (var `$routeBase`).


## SELURUH UI BAHASA INDONESIA (2026-12-09)
1. Locale default `id` (`config/app.php`). Tanggal/bulan pakai `translatedFormat()` (Januari, Mei, Agustus). Env Vercel boleh set `APP_LOCALE=id` biar pasti.
2. Teks Inggris di view diganti Indonesia: Absensi, Log Audit, Manajemen User/Payroll, Pengaturan, Laporan, form User (NIK, Jabatan, Peran, Atasan), Payroll Saya, sidebar, PDF absensi/izin, popup SweetAlert, picker tanggal glass (bulan + hari), login.
3. Pesan flash/error service + controller Indonesia (Attendance, Face, Gps, User, Payroll, Setting, OfficeLocation, RoleMiddleware).
4. Folder baru `lang/`: `id.json` + `id/{auth,pagination,passwords,validation}.php` (validasi + nama atribut Indonesia).
5. Excel laporan izin: status Disetujui/Menunggu/Ditolak. Seeder + `supabase/02_seed.sql`: role Administrator/Atasan/Karyawan.
6. DB lama: `roles.display_name` masih Inggris -> jalankan SQL di `handover.md` bagian 22 sekali.
7. Dibiarkan: view overtime lama (tanpa route), `welcome.blade.php`, nama kolom/route internal, cap foto.
8. WAJIB: `npm run build` (glass-picker.js berubah) + `php artisan view:clear`. BELUM dites jalan. Tes: buka semua halaman 3 role, cek tidak ada teks Inggris, form kosong -> pesan validasi Indonesia, login salah -> "Email atau kata sandi salah."

## WAJIB DALAM RADIUS CUSTOMER (2026-12-09)
1. Check-in + check-out KUNJUNGAN ditolak bila jarak ke titik customer > `visit_radius` (Settings). Radius 0 = mati. Sebelumnya cuma tandai off-location.
2. Customer tanpa titik lokasi tidak bisa dikunjungi (opsi disabled di form). ASUMSI, konfirmasi user.
3. UI: jarak live hijau/merah di form check-in + check-out kunjungan. Server cek final (`VisitService::radiusError`).
4. Check-in/out kerja harian tidak kena radius (tanpa customer). Tanpa SQL baru. BELUM dites jalan.
5. Tes: radius 300, di dalam = lolos; di luar = pesan jarak; check-out di luar = ditolak; customer tanpa pin = ditolak; radius 0 = bebas.

## KUNJUNGAN LUPA CHECK-OUT (2026-12-09)
1. Gabung opsi 1 (tutup manual) + 3 (tutup otomatis), TANPA batas jumlah.
2. Manual: halaman `visits/{id}/close`, isi jam selesai + alasan wajib. Tanpa foto/radius. Durasi TIDAK dihitung. Badge "Lupa check-out".
3. Otomatis: check-out kerja tidak ditolak lagi; kunjungan berjalan ditutup sistem (`close_type=auto`, check_out_at kosong). Badge "Ditutup otomatis".
4. Atasan/admin lihat badge, kolom "Lupa check-out" di rekap per sales, dan alasan di detail.
5. DB: kolom `close_type`, `close_reason` di `visits`. Jalankan `supabase/10_visit_lupa_checkout.sql` SEKALI (atau `php artisan migrate`).
6. Tes: kunjungan jalan -> tutup manual (jam < check-in ditolak, jam masa depan ditolak); kunjungan jalan -> check-out kerja -> kunjungan auto-close; durasi rekap tidak naik; badge muncul di 3 role.
7. Ide lanjut (belum): kunjungan kemarin yang masih berjalan otomatis ditutup tiap pergantian hari.

## LAPORAN RUTE HARIAN (2026-12-09)
1. Halaman `*/visits/route-report` (admin semua sales, atasan bawahan, karyawan diri sendiri): peta pin bernomor, tabel per titik, total, unduh PDF.
2. Jarak = jarak jalan OSRM dari server (1 request semua titik, cache 30 hari). Gagal = garis lurus x 1.3, ditandai "(est.)". Env: `OSRM_URL`, `OSRM_TIMEOUT`, `OSRM_FALLBACK_FACTOR`. Server demo publik tidak dijamin -> produksi pasang OSRM sendiri.
3. Per titik: tiba, selesai, durasi di lokasi, jarak dari titik sebelumnya, waktu tempuh nyata, est. waktu mobil. Total: kunjungan, km, jam di lokasi, jam perjalanan, jam di lapangan.
4. Kunjungan lupa check-out: waktu tidak dihitung, jarak tetap.
5. Tanpa SQL baru. BELUM dites jalan. Tes: sales 7 kunjungan 1 hari -> 9 titik (A..I), total km masuk akal vs Google Maps; matikan internet server -> tampil "(est.)"; PDF terunduh; atasan buka sales non-bawahan -> 403.
6. Ide lanjut (belum): rekap mingguan/bulanan per sales (total km, rata-rata kunjungan/hari), Excel.


## CUTI TANPA LAMPIRAN + PICKER TAHUN (2026-12-09)
1. Pengajuan cuti TIDAK ada upload dokumen lagi. Form `karyawan/cuti/create` tanpa field lampiran + tanpa script kompres foto. `Karyawan/CutiController::store` tidak validasi/simpan `attachment`. Pengaturan Jenis Cuti: kolom "Bukti" dan checkbox "Wajib lampiran bukti" dihapus; `LeaveTypeController` tidak baca `requires_attachment`.
2. Kolom DB `leave_types.requires_attachment` + `leaves.attachment` DIBIARKAN (data lama aman, tanpa SQL baru). Nilai `requires_attachment` di Cuti Khusus (seed true) diabaikan kode. Lampiran sakit (menu Izin) TIDAK berubah.
3. Input tahun saldo cuti (sales, atasan, admin Saldo Cuti) bukan lagi isi angka manual. Jadi picker glass tahun: kisi 12 tahun, panah geser 12 tahun, tombol "Tahun ini". Default tahun berjalan (2026). Pilih tahun = form langsung kirim (`onchange=this.form.submit()`), tombol Tampilkan dihapus di sales + admin (atasan tetap ada, karena ada filter lain).
4. Cara pakai: `<input type="text" data-year name="year" value="{{ $year }}">`. Picker di `resources/js/glass-picker.js` (tipe `year`, nilai `YYYY`), style pakai kelas `.gp-*` yang sudah ada. Dicatat di `design.md` Bagian 3.
5. File: `glass-picker.js`, `karyawan/cuti/{create,index}`, `atasan/cuti/index`, `admin/cuti/balances`, `admin/settings/leave-types`, `Karyawan/CutiController`, `Admin/LeaveTypeController`, `design.md`.
6. WAJIB `npm run build` (glass-picker.js berubah) + `php artisan view:clear`. Tanpa SQL baru. BELUM dites jalan (sandbox tanpa PHP; hanya `node --check` JS). Tes: ajukan cuti tanpa lampiran = sukses; Cuti Khusus tanpa lampiran = sukses; klik Saldo tahun = kisi tahun, pilih 2025 = halaman reload saldo 2025; dark + light mode; panel tidak terpotong kartu.
7. Ide lanjut (belum): batasi tahun picker (min/max), saldo tahun lain hanya yang ada data.

## AUDIT DROPDOWN SERAGAM GLASS (2026-12-09)
1. Hasil audit: dropdown/picker yang masih native (tidak ikut design.md) ada 3: select Jenis cuti (`karyawan/cuti/create`, `data-native`), select Tipe biaya di popup operasional (`admin/salaries/index`, `data-native`), input `datetime-local` (`karyawan/visits/close`). Picker glass tidak mendukung `datetime-local`.
2. Fix: `data-native` dibuang di 2 select (jadi dropdown glass otomatis, MutationObserver di `app.js` menangani select yang dibuat Alpine `x-for`). `datetime-local` diganti dua input: `end_date` (type date) + `end_time` (type time), `VisitController::close` gabung jadi `end_at` (`Y-m-d H:i`). Validasi jam < check-in dan masa depan tetap di `VisitService::forceClose`. Atribut `min`/`max` lama dibuang (picker belum dukung), server yang cek.
3. Select/date legacy (kelas `border-gray-300 dark:bg-gray-700`) di `admin/users/create|edit`, `admin/audit-logs/index`, `admin/attendances/index` (+ view overtime mati) diganti `glass-input w-full`. Sebelumnya sudah tampil glass lewat JS, ini bersih-bersih sumber.
4. Sudah sesuai, tidak diubah: semua `<select>` lain, input date/time/month (28), menu user di `layouts/app` (glass-panel). Dibiarkan: `components/dropdown` + `layouts/navigation` (sisa Breeze, tidak dipakai di mana pun), `<select multiple>` (tidak ada), SweetAlert (sengaja dilewati).
5. BELUM dites jalan. WAJIB `php artisan view:clear` (JS tidak berubah di langkah ini). Tes: Jenis cuti = panel glass + kuota muncul saat dipilih; popup operasional: Tambah biaya baru, Tipe = dropdown glass, simpan, nilai ikut; tutup kunjungan manual: tanggal + jam glass, jam < check-in ditolak, masa depan ditolak, sukses = ditutup; filter Users/Absensi/Log Audit tampil sama.
6. Risiko: select dalam `x-for` + `x-model` (popup operasional) belum pernah dites dengan glass. Bila Tipe tidak ikut tersimpan, kembalikan `data-native` di baris itu.

## PIN PETA BEDA WARNA PER SALES (2026-12-09)
1. Visits admin + atasan: pilih TANGGAL tanpa pilih sales = peta SEMUA sales hari itu (sebelumnya peta hanya muncul bila sales + tanggal dipilih). Pilih sales + tanggal = peta rute satu sales seperti lama (hijau/biru/merah/ungu, A,B,C).
2. Peta semua sales: warna pin = sales (12 warna `RouteBuilder::PALETTE`, urutan sales di daftar -> warna stabil lintas hari; lebih dari 12 sales warna berulang), angka di pin = urutan kunjungan sales itu, cincin merah = di luar radius, garis putus-putus per sales warna sales (tanpa OSRM), popup: customer, jam, nama sales + tujuan.
3. Legend chip di bawah peta: warna + nama + jumlah kunjungan (+ luar radius). Klik chip = filter sales itu (peta jadi rute rinci satu sales).
4. Hanya pin kunjungan (check-in kerja/check-out kerja tidak ditampilkan di peta semua sales). Atasan hanya sales bawahan. Filter status/customer/off tidak memengaruhi peta (semua kunjungan tanggal itu).
5. File: `RouteBuilder::forDayMany()`, `Admin|Atasan/VisitController`, `visits/manage.blade.php`, `resources/js/route-map.js` (`pin()` terima `color`), `resources/css/app.css` (`.gm-ring`), `design.md` Bagian 5. Tanpa SQL baru.
6. WAJIB `npm run build` + `php artisan view:clear`. BELUM dites jalan. Tes: admin buka Kunjungan, isi tanggal saja = peta banyak warna + legend; klik chip = rute satu sales; atasan hanya lihat bawahan; tanggal tanpa kunjungan = pesan kosong; pin off = cincin merah; dark mode.
7. Ide lanjut (belum): tombol tampil/sembunyi per sales di legend, pin check-in kerja kecil, peta semua sales rentang tanggal.

## KUNJUNGAN SALES: HAPUS KARTU CHECK-IN + FILTER RENTANG (2026-12-09)
1. Kartu "Check-in kerja dulu untuk mulai kunjungan" + tombol Check-in Kerja dihapus dari menu Kunjungan sales (check-in kerja tetap lewat menu Absensi/dashboard). Kartu aksi atas sekarang hanya muncul bila ada kunjungan berjalan (Check-out / Tutup) atau siap mulai (Mulai Kunjungan). Pesan "sudah check-out kerja" juga dihapus.
2. Filter: Dari tanggal + Sampai tanggal (default hari ini; param lama `date` = satu hari), Customer, Tujuan, Status (Berjalan/Selesai), Catatan (Di luar lokasi / Lupa check-out). Tombol cepat: Hari ini, 7 hari, Bulan ini, Reset. Server-side + paginasi 20, kolom Tanggal ditambah di tabel.
3. Peta: satu hari = rute A,B,C + jarak + tombol Laporan rute rinci (seperti lama). Rentang >1 hari = pin bernomor urut waktu, TANPA garis (lintas hari tidak bermakna), maks 300 titik, ikut filter. Komponen `<x-route-map :line="false">` (`data-line=0`), `RouteBuilder::forVisits()`.
4. File: `Karyawan/VisitController::index`, `karyawan/visits/index.blade.php`, `components/route-map.blade.php`, `route-map.js`, `RouteBuilder`. Tanpa SQL baru. WAJIB `npm run build` + `php artisan view:clear`. BELUM dites jalan.
5. Tes: belum check-in = tidak ada kartu atas; sudah check-in = tombol Mulai Kunjungan; rentang 7 hari = pin tanpa garis; filter customer/tujuan/status/catatan; Reset; klik Laporan rute rinci pada satu hari; paginasi bawa filter.
6. Belum: filter yang sama untuk atasan/admin sudah ada (Dari/Sampai/Customer/Status/off); Tujuan + Catatan "lupa check-out" belum ada di sana.

## KOMPATIBILITAS SAFARI (2026-12-09)
1. Audit kode (BELUM dites di perangkat Safari asli). Aman: `-webkit-backdrop-filter` (autoprefixer + manual), video kamera sudah `autoplay playsinline muted`, tanggal tidak di-parse dari string (bug klasik Safari), picker glass bukan input native, `createImageBitmap`/`DataTransfer` Safari 15+ (ada try/catch).
2. Fix: (a) font input 16px di layar sentuh (iOS Safari zoom otomatis bila < 16px); (b) `100dvh` menggantikan `100vh` (toolbar iOS) di body + `.min-h-screen`; (c) `localStorage` dibungkus try/catch di layout app + guest (Safari blokir storage = error + tema/Alpine rusak); (d) `video.play()` eksplisit setelah `srcObject` (Safari kadang tidak autoplay). File: `resources/css/app.css`, `layouts/app|guest.blade.php`, `resources/js/capture-form.js`.
3. Sisa catatan (tidak diubah): `background-attachment: fixed` diabaikan iOS (gradasi ikut scroll, hanya visual); kamera/GPS wajib HTTPS (Vercel OK); browser dalam aplikasi (WhatsApp/Instagram/Facebook) sering blokir kamera + lokasi -> sales harus buka di Safari/Chrome langsung; iOS wajib Location Services + izin Safari; izin kamera/lokasi Safari bisa tanya tiap kali.
4. WAJIB `npm run build` + `php artisan view:clear`. Tes di iPhone: login + dark toggle, Check-in kerja (kamera + GPS), mulai kunjungan, ketuk kolom input (tidak zoom), halaman pendek (tidak ada scroll kosong), mode private Safari.

## CHECK-IN KERJA: PILIH CUSTOMER KUNJUNGAN PERTAMA (2026-12-09)
1. Form Check-in Kerja punya dropdown glass "Kunjungan pertama (opsional)" (customer aktif milik sales). Isi = setelah check-in sukses langsung redirect ke form Mulai Kunjungan dengan customer terpilih (`karyawan.visits.create?customer=ID`, pemilih customer sudah ada). Kosong = balik ke halaman Absensi seperti lama.
2. Nama field `first_customer_id` (BUKAN `customer_id`) supaya nama customer tidak ikut tercap di foto check-in kerja. Slot `fields` komponen `x-capture-form`.
3. TIDAK disimpan di DB (hanya pengarah alur): atasan/admin belum melihat "rencana kunjungan pertama". Check-in kerja dan check-in kunjungan tetap dua langkah (dua foto + dua GPS).
4. File: `Karyawan/AttendanceController` (checkInForm, checkIn), `karyawan/attendance/check-in.blade.php`. Tanpa SQL baru. WAJIB `php artisan view:clear`. BELUM dites jalan.
5. Tes: check-in pilih customer -> landing form kunjungan dengan customer terpilih + peta A->B; check-in tanpa pilih -> Absensi; customer tanpa titik lokasi -> pesan di form kunjungan; customer milik sales lain (manipulasi ID) -> diabaikan.
6. Ide lanjut (belum): simpan rencana di kolom `attendances.first_customer_id` (tampil ke atasan), daftar rencana banyak customer, tandai customer tanpa titik di dropdown.

## MENU KUNJUNGAN ADMIN (2026-12-09) — penjelasan + cek
1. Menu Kunjungan admin (`/admin/visits`) = daftar SEMUA kunjungan customer semua sales (bukan absensi kerja). Tanpa filter = semua; ada rekap per sales, peta (tanggal saja = peta semua sales berwarna; sales + tanggal = rute), tabel, klik Lihat = detail foto/peta. Atasan: menu Kunjungan Tim, hanya bawahan (`supervisor_id`). Header admin diubah dari "Visits" jadi "Kunjungan".
2. Kasus user: kunjungan tidak muncul di admin. Kode tidak punya filter bawaan, jadi penyebab paling mungkin: (a) yang dilakukan baru Check-in KERJA (masuk menu Absensi, bukan Kunjungan) — kunjungan baru ada setelah Mulai Kunjungan -> Check-in Kunjungan sukses (pesan "Check-in kunjungan berhasil"); pilih customer di check-in kerja hanya mengarahkan ke form, belum membuat kunjungan; (b) filter nyangkut di URL -> klik Reset; (c) akun atasan dan sales belum punya `supervisor_id`; (d) deploy belum terbaru.
3. Cek: halaman Kunjungan di akun sales harus menampilkan baris (Berjalan/Selesai). Ada di sales tapi tidak di admin = laporkan URL + filter. Tidak ada di sales = kunjungan belum tersimpan (lihat pesan error / Vercel Logs).

## KLAIM BBM + KENDARAAN + ATASAN KUNJUNGAN (2026-12-10) — baru
Keputusan user (hasil diskusi):
1. Klaim BBM = audit/monitoring saja. TIDAK masuk payroll, item operasional BBM di menu Gaji tidak disentuh.
2. Sales + atasan boleh klaim (atasan biasanya pakai mobil). Admin yang ACC (atasan tidak ACC).
3. Km resmi = selisih odometer antar klaim disetujui. Km GPS kerja = pembanding. Gabungan A (odometer) + B (GPS).
4. Master kendaraan: plat, merk, jenis BBM, km/liter, pemakai. Konsumsi km/liter dipakai hitung liter wajar.
5. Atasan boleh KUNJUNGAN ke customer milik sales bawahannya SAJA. Customer sales atasan lain / pool / sales tanpa supervisor: tidak bisa dikunjungi, tidak bisa dilihat. Atasan jadi bisa check-in/out kerja.

Yang dibuat:
1. Tabel `vehicles` + `fuel_claims`. SQL `supabase/11_bbm.sql` (WAJIB sekali setelah 10) atau migrasi `2026_12_10_100000_create_fuel_tables`.
2. Form klaim (sales `/karyawan/bbm`, atasan `/atasan/saya/bbm`): kendaraan, tanggal nota, jenis BBM, liter, total (harga/liter dihitung), odometer, centang isi penuh, foto nota (jpg/png, dikecilkan di browser, maks 4MB), catatan. Odometer harus > klaim sebelumnya (non-ditolak). Klaim kembar ditolak. Hapus hanya saat menunggu.
3. Admin: menu Klaim BBM dengan tab Klaim | Audit km vs liter | Kendaraan. Review klaim: foto nota, cek km vs liter, Setujui (odometer boleh dikoreksi, dicek urutan terhadap klaim disetujui lain) atau Tolak (alasan wajib). Audit per kendaraan per periode (maks 92 hari) + toleransi % (default 20).
4. Flag audit: merah = liter nota > wajar + toleransi, odometer < km GPS. Kuning = odometer > km GPS + toleransi (kemungkinan pakai pribadi), liter terlalu sedikit, tanpa data GPS. Info = klaim pertama tanpa pembanding / ada klaim tidak penuh.
5. Atasan: grup rute `atasan.saya.*` (absensi, kunjungan, BBM) pakai controller sales yang sama lewat helper `my_route_name()`. Menu baru: Absensi Saya, Kunjungan Saya, Klaim BBM. Akses customer: `Customer::scopeVisitableBy` + cek ulang di `VisitService::start`. Laporan rute atasan sendiri: `atasan.saya.visits.route-report`.
6. File: `app/Support/helpers.php`, `Models/{Vehicle,FuelClaim}`, `Services/FuelAuditService`, `Admin/{FuelClaimController,VehicleController}`, `Karyawan/FuelClaimController`, view `karyawan/bbm/*`, `admin/bbm/*`, komponen `bbm-tabs` + `fuel-flags`. Diubah: `Customer`, `VisitService`, `Karyawan/{Attendance,Visit}Controller` + view absensi/kunjungan, `VisitRouteReportController`, `visits/route-report`, 3 sidebar, `routes/web.php`.

ASUMSI (konfirmasi user):
- Tiap klaim = isi penuh (full tank) kecuali centang dilepas; liter wajar hanya valid untuk isi penuh.
- Km GPS dihitung untuk hari (klaim sebelumnya, klaim ini], milik pemakai kendaraan. Km GPS = batas bawah (hanya titik kerja + kunjungan, bukan seluruh pemakaian).
- Satu kendaraan = satu pemakai; satu pemakai boleh banyak kendaraan.
- Atasan kunjungan tercatat atas nama atasan; TIDAK tampil di daftar Kunjungan si sales. Tampil di admin.
- Efek samping: payroll atasan (operasional per hari hadir, potongan absen) kini ikut data absensi atasan karena atasan bisa check-in.
- Lampiran nota di bucket public (sama seperti lampiran lain).

Risiko: audit menghitung rute lewat OSRM per hari (cache 30 hari hari lampau). Muat pertama untuk periode panjang bisa lambat / kena timeout Vercel; produksi pasang OSRM sendiri atau persempit periode.

WAJIB setelah deploy: jalankan `11_bbm.sql`, `php artisan view:clear`. Tanpa perubahan JS, tanpa `npm run build`. BELUM dites jalan di Laravel (sandbox tanpa composer; hanya `php -l` + keseimbangan Blade).

Tes:
- Admin tambah kendaraan, pasang ke sales + ke atasan. Pemakai tanpa kendaraan: tombol klaim hilang, pesan jelas.
- Sales klaim 1 (odometer 10.000), admin setujui. Klaim 2 (odometer 10.300, liter sesuai) setujui = review tanpa flag. Odometer <= 10.000 = ditolak form. Klaim 3 liter berlebih = flag merah.
- Hari kerja tanpa check-in/kunjungan di rentang = flag kuning "tanpa data GPS".
- Atasan: check-in kerja, Kunjungan Saya hanya menampilkan customer bawahan; URL kunjungan ke customer sales lain = ditolak; Absensi Tim + Kunjungan Tim tetap hanya bawahan; route-report atasan sendiri jalan; sales tanpa supervisor tidak muncul.
- Admin Kunjungan menampilkan kunjungan atasan. Sales tidak melihat kunjungan atasan di daftarnya.

Ide lanjut (belum): widget klaim menunggu di dashboard admin, Excel/PDF audit BBM, preselect jenis BBM dari kendaraan, atasan ACC klaim bawahan, lampiran nota bucket privat, saran konsumsi km/liter dari data riil.

## SUSULAN: ADMIN BISA FILTER ATASAN (2026-12-10)
1. Dropdown pegawai admin di Kunjungan, Absensi, Laporan rute kini karyawan + atasan (sebelumnya hanya karyawan). Kunjungan, rute, dan absensi atasan bisa difilter/dilihat admin. Peta semua sales ikut menampilkan atasan (warna sendiri).
2. Dashboard insights admin TIDAK diubah: tetap hanya sales (KPI hadir x / total sales tidak bercampur atasan).
3. File: `Admin/VisitController`, `Admin/AttendanceController`, `VisitRouteReportController`. Tanpa SQL. BELUM dites jalan.
4. Tes: admin Kunjungan filter nama atasan; laporan rute admin pilih atasan; Absensi admin filter atasan.
5. Masih belum: kartu klaim BBM menunggu di dashboard admin, Excel/PDF audit BBM, jenis BBM otomatis dari kendaraan, tombol aksi di dashboard atasan.

## SUSULAN 2: 3 GAP KECIL (2026-12-10)
1. Filter atasan admin: dicek ulang, sudah ada di kode (Admin/VisitController, Admin/AttendanceController, VisitRouteReportController). Tidak ada perubahan. Controller masih karyawan-only: Admin/CustomerController, Admin/ReportController, Admin/CutiController (sengaja, belum diminta).
2. Dashboard admin: kartu "Klaim BBM menunggu" (jumlah `fuel_claims.status = pending`), link ke `admin.bbm.index?status=pending`. Grid ringkasan jadi `xl:grid-cols-5`. File: `Admin/DashboardController` (`$pendingBbm`), `admin/dashboard.blade.php`.
3. Form klaim BBM: jenis BBM otomatis terisi dari kendaraan terpilih (Alpine `fuel` + `$watch('vid')`), tetap bisa diganti manual; old() tetap dihormati. File: `karyawan/bbm/create.blade.php`.
4. Dashboard atasan: panel "Saya hari ini" (status kerja sendiri) + tombol Check-in sekarang / Mulai kunjungan / Check-out kerja / Check-out kunjungan / Lupa check-out / Klaim BBM, rute `atasan.saya.*`. File: `Atasan/DashboardController` (`$myAttendance`, `$myOngoing`), `atasan/dashboard.blade.php`.
5. Tanpa SQL, tanpa `npm run build`. WAJIB `php artisan view:clear`. BELUM dites jalan (sandbox tanpa php).
6. Tes: admin dashboard kartu BBM angka sesuai klaim pending, klik -> daftar terfilter. Form BBM pilih kendaraan -> jenis BBM berubah sesuai kendaraan, ganti manual tetap terkirim. Atasan belum check-in -> tombol Check-in; setelah check-in -> Mulai kunjungan; saat kunjungan berjalan -> Check-out kunjungan.
7. Masih belum: Excel/PDF audit BBM, design.md catat halaman BBM, tes jalan semua kode BBM (prioritas klaim, review, audit, akses customer atasan, timeout OSRM audit), atasan ACC klaim bawahan, lampiran nota bucket privat.

## SUSULAN 3: UNDUH AUDIT BBM EXCEL/PDF (2026-12-10)
1. Halaman Audit BBM punya tombol Unduh Excel dan Unduh PDF (tampil hanya bila ada baris dan rentang <= 92 hari). Ikut filter aktif (from, to, user_id).
2. Route baru `admin.bbm.audit.export` (`GET /admin/bbm/audit/export?format=xlsx|pdf`). Rentang > 92 hari atau tanpa klaim disetujui = kembali dengan pesan error (ditampilkan di atas tabel).
3. `Admin/FuelClaimController`: logika hitung dipindah ke `buildAudit()` (dipakai `audit` + `auditExport`). Excel pakai `ReportExport` (maatwebsite). PDF pakai dompdf, view `reports/fuel-audit-pdf.blade.php` (A4 landscape). Kolom Excel: Plat, Pemakai, Km/L, Klaim, Total, Km odometer, Km GPS, Liter wajar, Liter nota, Selisih %, Catatan (flag: MERAH/KUNING/INFO).
4. Tanpa SQL, tanpa npm build. WAJIB `php artisan view:clear` (+ `route:clear` bila route di-cache). BELUM dites jalan.
5. Tes: audit periode berisi klaim disetujui -> unduh Excel (kolom benar, angka bukan teks) dan PDF (landscape, flag berwarna). Periode kosong / > 92 hari -> tombol hilang; URL manual -> pesan error. Filter pemakai ikut terbawa.
6. design.md sudah dicatat (halaman BBM, kartu KPI BBM, panel atasan). Masih belum: tes jalan semua kode BBM, atasan ACC klaim bawahan, lampiran nota bucket privat.

## SUSULAN 4: KENDARAAN PINDAH KE PENGATURAN (2026-12-10)
1. Master kendaraan jadi submenu Pengaturan (tab: Umum | Jenis Cuti | Kendaraan | Gaji). URL baru `/admin/settings/kendaraan`; nama rute TETAP `admin.vehicles.*` (controller, view, redirect tidak berubah).
2. Tab Kendaraan dihapus dari submenu Klaim BBM (sisa: Klaim | Audit km vs liter). Sidebar: `admin.vehicles.*` aktif di menu Pengaturan, bukan Klaim BBM.
3. File: `routes/web.php`, `components/{bbm-tabs,settings-tabs}`, `layouts/sidebar/admin`, `admin/bbm/vehicles.blade.php` (header + tab pakai Pengaturan). Tanpa SQL. WAJIB `php artisan route:clear` + `view:clear`. BELUM dites jalan.
4. Tes: Pengaturan -> tab Kendaraan (tambah, edit, nonaktif, hapus yang tanpa klaim); sidebar Pengaturan menyala; Klaim BBM hanya 2 tab; bookmark lama `/admin/vehicles` = 404 (URL berubah).
5. Pertanyaan terbuka: klaim BBM hanya atasan, atau sales tetap boleh? (saat ini sales + atasan).

## SUSULAN 5: REKAP KLAIM BBM MINGGUAN/BULANAN PER ORANG (2026-12-10)
1. Tab baru "Rekap" di Klaim BBM (Klaim | Rekap | Audit km vs liter): total klaim per sales/atasan per minggu atau per bulan. Route `admin.bbm.recap` (`/admin/bbm/recap`) + `admin.bbm.recap.export` (`?format=xlsx|pdf`).
2. Filter: Periode (Bulanan default / Mingguan), Dari, Sampai (default bulan berjalan), Pemakai. Maks 366 hari. Satu baris per orang per periode. Minggu = Senin-Minggu, bulan = kalender, dikelompokkan menurut `claim_date` (tanggal nota).
3. Kolom: Periode, Nama, Peran (Sales/Atasan), Klaim, Liter, Total (hanya disetujui), Menunggu (jumlah + Rp, dihitung terpisah, tidak masuk total). Ditolak tidak dihitung. Kartu ringkasan: total disetujui, total liter, total menunggu. Excel + PDF (portrait, baris total).
4. File: `Admin/FuelClaimController` (`recap`, `recapExport`, `buildRecap`), `admin/bbm/recap.blade.php`, `reports/fuel-recap-pdf.blade.php`, `components/bbm-tabs`, `routes/web.php`. Tanpa SQL. WAJIB `php artisan route:clear` + `view:clear`. BELUM dites jalan.
5. Tes: bulanan 1 sales 2 bulan -> 2 baris; mingguan batas Senin; klaim pending muncul di kolom Menunggu bukan Total; ditolak tidak muncul; filter pemakai atasan; unduh Excel/PDF; rentang > 366 hari -> pesan error.
6. Keputusan default (belum dikonfirmasi user): kalender, satu baris per orang per periode. Pertanyaan terbuka: klaim BBM hanya atasan atau sales tetap boleh?

## KEPUTUSAN (2026-12-10)
1. Klaim BBM: SEMENTARA sales dan atasan sama-sama boleh klaim (tidak ada perubahan kode). Pertanyaan "hanya atasan?" ditutup untuk saat ini; bisa dibuka lagi nanti.
2. Bila nanti diubah jadi atasan saja: hapus menu + rute `karyawan.bbm.*` di sisi sales, pemakai kendaraan di admin hanya atasan, dropdown audit/rekap hanya atasan. Klaim lama sales tetap aman.

## SUSULAN 6: SIDEBAR MEPET DI IPAD SAFARI (2026-12-10)
1. Keluhan: di iPad (Safari) akun atasan, sidebar terlalu mepet dengan isi halaman. Dugaan penyebab: label item aktif sidebar menjorok keluar (nama panjang sampai ±190px dari tepi layar) sedangkan konten mulai di 160px, jadi menimpa/mepet.
2. Perbaikan (tampilan saja, menu + fungsi tidak berubah): `layouts/app.blade.php` konten `md:pl-[128px]` -> `md:pl-[172px]` (semua role, satu layout). `resources/css/app.css`: aturan baru `@media (min-width: 768px) and (max-height: 700px)` merapatkan padding vertikal + jarak item sidebar supaya menu panjang muat di layar pendek (iPad landscape). design.md dicatat.
3. WAJIB `npm run build` (kelas Tailwind + CSS berubah) + `php artisan view:clear`. BELUM dites di iPad.
4. Tes iPad Safari (portrait + landscape, atasan): klik item "Kunjungan Saya" / "Kunjungan Tim" (label terpanjang), label tidak menimpa konten; semua 11 menu terlihat tanpa terpotong; admin (12 menu) juga cek.
5. Bila maksud keluhan berbeda (mis. jarak dalam sidebar antar ikon, atau sidebar terpotong atas/bawah): kirim screenshot iPad, sesuaikan.

## SUSULAN 7: LOGIN TIDAK "PAGE EXPIRED" + SESI TERSIMPAN (2026-12-10)
1. Keluhan: login kemarin sore, hari ini halaman di-refresh muncul "Page Expired" (419). Penyebab: token CSRF terikat sesi; sesi default 120 menit, dan halaman login lama bisa dipulihkan dari cache/bfcache Safari dengan token basi.
2. `config/session.php`: `SESSION_LIFETIME` default 120 -> 43200 menit (30 hari). CATATAN: bila `.env` server punya `SESSION_LIFETIME=120`, ubah/hapus (nilai `.env` menang). Setelah ubah `.env`: `php artisan config:clear`.
3. `login.blade.php`: "Ingat saya" tercentang default (cookie remember Laravel, tetap tersimpan setelah sesi habis; bisa dicentang-lepas di perangkat umum). Script `pageshow` -> reload bila halaman dipulihkan dari bfcache.
4. `AuthenticatedSessionController::create`: header `Cache-Control: no-store` untuk halaman login (tidak disimpan cache browser).
5. `bootstrap/app.php`: handler `TokenMismatchException` (419): POST /login -> redirect ke login dengan pesan "Halaman sempat kedaluwarsa. Silakan masuk lagi." (email terisi ulang); halaman lain -> kembali dengan peringatan, input (tanpa password) dipertahankan. JSON tidak diubah. Tidak ada lagi layar "Page Expired".
6. Tanpa SQL. `php artisan config:clear`, `view:clear`, `npm run build` (view berubah, aman). Tabel `sessions` (driver database) sudah ada. BELUM dites jalan.
7. Tes: login (ingat saya tercentang) -> tutup tab, buka lagi hari berikut -> tetap masuk. Buka login di tab, `php artisan session:flush`/hapus cookie, submit -> redirect ke login + pesan, bukan 419. Safari iPad: login, back ke halaman login -> reload otomatis.
8. Batas: bila akun logout manual / cookie browser dihapus / lewat 30 hari tanpa aktivitas dan remember dimatikan, tetap harus login ulang (wajar). Perangkat bersama: lepas centang "Ingat saya".

## SUSULAN 8: LUPA CHECK-OUT KERJA (2026-12-10)
1. Latar: check-out kerja hanya bisa di hari yang sama; lupa = pulang "-" selamanya (contoh Testa 08 Des). Alur kunjungan sudah punya "Lupa check-out?", kerja belum.
2. Alur baru (sales + atasan): absensi hari SEBELUMNYA yang sudah check-in tapi belum check-out memunculkan banner "Kamu lupa check-out kerja" (Dasbor sales, Dasbor atasan, halaman Absensi), satu tombol per tanggal (maks 5). Form: jam pulang (H:i) + alasan (min 5 huruf). TANPA foto/GPS. Hanya tanggal yang sudah lewat (hari ini tetap pakai check-out biasa, foto + lokasi).
3. Validasi: milik sendiri, sudah check-in, belum check-out, tanggal < hari ini, jam pulang >= jam check-in hari itu. Durasi kerja dihitung dari jam check-in sampai jam pulang. Kunjungan masih berjalan sampai tanggal itu ditutup otomatis (`close_type=auto`). Audit log `attendance_force_check_out`.
4. Admin: Data Absensi kolom Check-out diberi badge "manual" (hover = alasan); halaman detail absensi menampilkan baris "Pulang manual" + alasan.
5. DB: migrasi baru `2026_12_10_140000_add_close_type_to_attendances` (kolom `attendances.close_type`, `close_reason`). KOREKSI: DB produksi = Supabase, jadi jalankan `supabase/12_absensi_lupa_checkout.sql` di Supabase SQL Editor (BUKAN `php artisan migrate`). Tanpa SQL ini simpan check-out manual gagal dengan "Proses gagal. Coba lagi...". Setelah itu deploy ulang (Vercel).
6. File: migrasi; `Models/Attendance` (fillable + `forgottenFor()`); `Services/AttendanceService::forceCheckOut`; `Services/VisitService::autoCloseOngoing($user, $untilDate)`; `Karyawan/AttendanceController` (`forgotForm`, `forgot`); routes `attendance.forgot` + `attendance.forgot.submit` (grup karyawan dan atasan.saya); view `karyawan/attendance/forgot`, komponen `forgot-checkout-banner`; patch dasbor sales/atasan, halaman absensi, admin attendances index/show. BELUM dites jalan.
7. Tes: akun Testa (08 Des pulang "-") -> banner muncul di Dasbor, klik, isi jam >= 14:17 + alasan -> riwayat 08 Des terisi, admin lihat badge manual + alasan. Jam < jam masuk ditolak. Alasan < 5 huruf ditolak. Tanggal hari ini tidak punya banner. Atasan sama.
8. Catatan desain: tidak ada batas hari mundur (banner maks 5 tanggal terbaru). Opsi lanjutan: batasi mis. 7 hari, atau butuh ACC admin sebelum dihitung payroll (belum diputuskan).

## KEPUTUSAN 2 (2026-12-10): BATAS LUPA CHECK-OUT 7 HARI
1. Jawaban user "boleh" atas pilihan (batasi 7 hari / ACC admin) dibaca = batasi 7 hari. ACC admin TIDAK dibuat.
2. `Attendance::FORGOT_CHECKOUT_DAYS = 7`. Banner hanya untuk tanggal dalam 7 hari terakhir; form/proses menolak lebih lama ("Lewat 7 hari, tidak bisa diisi sendiri. Hubungi admin."). Form menyebut batas 7 hari.
3. Belum ada fitur admin edit jam pulang absensi. Kasus > 7 hari saat ini tidak bisa dikoreksi lewat aplikasi (ide: admin edit absensi). Ubah angka 7 di konstanta bila perlu. Tanpa migrasi tambahan; `view:clear`.

## SUSULAN 9: SLIP GAJI DIPECAH 3 (2026-12-10)
1. Slip gaji sekarang 3 slip terpisah: (a) Slip Gaji Bulanan = gaji pokok - potongan absen - BPJS Kesehatan - BPJS Ketenagakerjaan; (b) Slip Biaya Operasional = rincian item operasional + total; (c) Slip Bonus = bonus bulan itu. Jumlah ketiganya = `total_salary` (rumus `computeTotal` tidak berubah, payroll/DB tidak berubah).
2. Halaman slip (sales `karyawan/payroll/show`, admin `admin/payrolls/show`): 3 kartu, masing-masing tombol "Unduh PDF" (satu slip), tombol atas "Unduh semua (3 slip)" (PDF 3 halaman), dan kartu "Total diterima (3 slip)". Form koreksi bonus/hari absen admin tetap di bawah.
3. Unduh: rute download lama, tambah query `?slip=gaji|operasional|bonus`; tanpa query = 3 halaman. Nama file `slip-{gaji|operasional|bonus|gaji-lengkap}-{NIK}-{periode}.pdf`.
4. File: `Models/Payroll` (`SLIPS`, `slipTotal()`), `components/salary-slip` (prop `type` + slot `actions`), `pdf/salary-slip` (loop per slip, page break), `Services/PayrollService::generateSlipPdf($payroll, $slip)`, `Karyawan|Admin/PayrollController::download`, dua view show. Tanpa SQL. `php artisan view:clear`. BELUM dites jalan.
5. Tes: buka slip Testa Des 2026 -> 3 kartu, jumlah = Rp 4.600.000 (5.000.000 - 400.000 absen, op 0, bonus 0). Unduh per slip dan semua. Admin ubah bonus -> kartu bonus dan total ikut. `?slip=ngawur` -> jatuh ke 3 halaman. Slip karyawan lain -> 403.
6. Catatan: slip Operasional dan Bonus tetap tampil walau Rp 0 (konsisten 3 slip). Bisa disembunyikan bila 0 (belum diputuskan).

## BUG LUPA CHECK-OUT (2026-12-10, dari tes iPad)
1. Tes Testa 08 Des: jam 14:00 -> "Jam pulang tidak boleh lebih awal dari jam check-in (14:17)" = validasi BENAR (14:00 < 14:17). Jam 14:58 -> "Proses gagal. Coba lagi. Jika berulang, hubungi admin." = exception (catch di `forgot()`).
2. Penyebab: kolom `attendances.close_type` / `close_reason` belum ada di DB Supabase (SQL belum dijalankan; sebelumnya notes salah menulis `php artisan migrate`). Perbaikan: file baru `supabase/12_absensi_lupa_checkout.sql` + `supabase/README.md` diperbarui. Jalankan sekali di SQL Editor.
3. Pelajaran: SETIAP kolom/tabel baru = buat file SQL `supabase/NN_*.sql` (proyek ini Supabase + Vercel, bukan migrate otomatis).
4. Tes ulang: jam pulang >= 14:17 (mis. 14:58) + alasan -> sukses, riwayat 08 Des terisi, admin lihat badge manual. Bila masih gagal: lihat log error Vercel (baris "Attendance forceCheckOut gagal").

## SUSULAN 10: ALAMAT CUSTOMER DROPDOWN WILAYAH BERTINGKAT (2026-12-10)
1. Permintaan: saat isi/tambah alamat customer ada dropdown provinsi > kabupaten/kota > kecamatan sesuai data wilayah Indonesia terbaru.
2. Sumber data (hasil pencarian): repo `cahyadsn/wilayah` (GitHub), file `db/wilayah.sql` = Kepmendagri No 300.2.2-2430 Tahun 2025 (terbaru yang ditemukan; versi sebelumnya 300.2.2-2138/2025). Kode format `11`, `11.01`, `11.01.01`. API publik yang ditemukan hanya template/demo (versi data tidak jelas) -> TIDAK dipakai; data disimpan sendiri di Supabase.
3. Kode (selesai, belum dites jalan): tabel `regions` (code, name, level 1/2/3, parent_code); kolom baru di `customers`: `province_code, province, regency_code, regency, district_code, district`; `Models/Region` (`resolve()`: nama diisi dari DB berdasarkan kode, validasi sejalur); `WilayahController@children` (route `wilayah.children`, `GET /wilayah?parent=`, cache 1 hari); komponen `components/region-select` (3 dropdown Alpine, preselect saat edit/old()); `customers/_form` (dipakai admin + sales + atasan) = 3 dropdown + textarea "Alamat lengkap (jalan, nomor, RT/RW, kelurahan/desa)"; `Customer::full_address` dipakai di tabel dan detail customer (admin, atasan, sales). Validasi di `Admin|Karyawan/CustomerController`.
4. SQL: `supabase/13_wilayah.sql` (tabel + kolom, jalankan sekali di SQL Editor setelah 12). DATA wilayah: `supabase/13_wilayah_data.sql` BELUM ADA — sandbox tanpa internet. Langkah: user download `db/wilayah.sql` dari github.com/cahyadsn/wilayah, upload ke chat -> dikonversi ke Postgres (hanya level provinsi, kab/kota, kecamatan, sekitar 7.800 baris; desa/kelurahan tidak dimasukkan).
5. Customer lama: alamat teks tetap, dropdown kosong (opsional diisi saat edit). Dropdown tidak wajib.
6. Belum: level kelurahan/desa (opsional, ±84 ribu baris), pencarian peta otomatis dari wilayah terpilih.
7. Tes: tambah customer, pilih provinsi -> kab/kota -> kecamatan terisi berantai; simpan; edit -> dropdown terpilih; ganti provinsi -> kab/kota dan kecamatan reset; kode ngawur dari browser -> nama kosong (ditolak diam-diam).

## SUSULAN 10b: DATA WILAYAH SIAP (2026-12-10)
1. User upload `wilayah-master.zip` (repo cahyadsn/wilayah). `db/wilayah.sql` berisi 91.599 baris: 38 provinsi, 514 kab/kota, 7.285 kecamatan, 83.762 desa/kelurahan. Header file menyebut Kepmendagri 300.2.2-2138/2025 (README repo menyebut 2430/2025), terakhir diedit 2026-02-13.
2. Dibuat `supabase/13_wilayah_data.sql`: 7.837 baris (level 1-3, tanpa desa), batch 500 baris, `ON CONFLICT DO UPDATE` (aman diulang), ukuran ±290 KB. Dicek dengan sqlite sebagai proksi (tanpa Postgres di sandbox): jumlah per level cocok, semua parent_code valid, apostrof ter-escape. Contoh: 35 Jawa Timur > 35.73 Kota Malang > 35.73.01 Blimbing. Nama sudah berawalan "Kabupaten"/"Kota".
3. Urutan jalan di Supabase SQL Editor: `12_absensi_lupa_checkout.sql` (bila belum), `13_wilayah.sql`, lalu `13_wilayah_data.sql`. Setelah itu deploy ulang Vercel. Bila editor lambat/terputus: jalankan per bagian (potong di baris `INSERT INTO`), atau minta dipecah jadi beberapa file.
4. Cek setelah import: `SELECT level, count(*) FROM regions GROUP BY level;` harus 1=38, 2=514, 3=7285.
5. Desa/kelurahan (83.762 baris) belum dimasukkan; bisa menyusul bila diminta (butuh level 4 di tabel dan dropdown keempat).

## SUSULAN 10c: DATA WILAYAH PERMANEN DI PROJECT, BUKAN SQL (2026-12-10)
1. Permintaan user: data wilayah jangan di SQL/database, jadikan data permanen di project. Dikerjakan: tabel `regions`, model `Region`, migrasi `create_regions_table`, dan `supabase/13_wilayah_data.sql` DIHAPUS.
2. Data = 553 file JSON di `database/data/wilayah/`: `root.json` (38 provinsi), `{kode_prov}.json` (kab/kota, 514 total), `{kode_kab}.json` (kecamatan, 7.285 total); ±400 KB total. Desa/kelurahan tidak dimasukkan. Ikut ter-deploy bersama kode ke Vercel (tidak ada `.vercelignore`). `build.py` + `README.md` di folder itu (cara memperbarui dari `wilayah.sql` terbaru).
3. Kode: `App\Support\Wilayah` (`children`, `find`, `resolve`; validasi kode regex, nama diisi dari data), `WilayahController@children` baca file langsung (tanpa DB, tanpa cache DB; header `Cache-Control: private, max-age=86400`), `Admin|Karyawan/CustomerController` pakai `Wilayah::resolve`. Komponen dropdown dan route `wilayah.children` tidak berubah.
4. SQL yang tersisa untuk wilayah HANYA `supabase/13_wilayah.sql` (6 kolom di `customers`: province_code, province, regency_code, regency, district_code, district). Tidak perlu import data. Urutan: 12 (bila belum), lalu 13, lalu deploy ulang Vercel.
5. Keuntungan: tidak ada import 7.837 baris, tidak ada query DB tiap pilih dropdown; kekurangan: memperbarui data = commit file JSON baru + deploy.
6. Tes: tambah customer di admin dan sales, pilih Jawa Timur > Kota Malang > Blimbing, simpan; edit -> dropdown terpilih; `GET /wilayah` tanpa login -> redirect login; `GET /wilayah?parent=35` -> daftar kab/kota Jatim; `?parent=../x` -> `[]`.

## ALAMAT TAMBAHAN CUSTOMER (2026-12-10) — baru
Permintaan user: 1 customer bisa punya 2 atau 3 alamat (lebih juga tidak masalah), alamat dipilih saat kunjungan.
CATATAN: status "model, SQL, controller, route alamat tambahan sudah jadi" TIDAK ditemukan di zip `absensi_sales-bbm` (tidak ada tabel/model/route alamat). Semua dibuat ulang di sesi ini. Bila ada versi lain di akun/sesi lain, JANGAN digabung mentah-mentah (nama tabel `customer_addresses` bisa bentrok).

Keputusan desain:
1. Alamat utama tetap di tabel `customers` (tidak dipindah, data lama aman). Alamat tambahan = tabel baru `customer_addresses` (label, alamat, wilayah prov/kab/kec, lat/lng, catatan, aktif). Tanpa batas jumlah.
2. Kunjungan menyimpan alamat yang dikunjungi: kolom `visits.customer_address_id` (NULL = alamat utama). Cek radius, jarak, peta A->B, cap foto, rute harian, laporan rute memakai titik alamat terpilih (bukan selalu titik utama).
3. Sales: tambah/edit/hapus alamat customer miliknya + pool (aturan sama seperti edit customer). Admin: semua customer. Atasan: read-only (lihat daftar + peta saja).
4. Alamat yang sudah punya kunjungan tidak bisa dihapus (nonaktifkan lewat Edit). Alamat nonaktif tidak muncul di pilihan kunjungan.
5. Form Mulai Kunjungan: dropdown "Alamat yang dikunjungi" muncul hanya bila customer punya >1 alamat aktif. Alamat utama tanpa titik tapi ada alamat tambahan bertitik = otomatis pilih yang bertitik.
6. Link "Kunjungi" per alamat di halaman customer sales: `karyawan.visits.create?customer=ID&address=ID`.

File baru: `Models/CustomerAddress`, `Http/Controllers/CustomerAddressController` (admin + sales, peran dari awalan rute), `database/migrations/2026_12_10_160000_create_customer_addresses`, `supabase/14_alamat_customer.sql`, view `customers/address-form`, `customers/_addresses` (daftar + peta semua titik).
Diubah: `Customer` (relasi `addresses`, `visitPlaces()`, `placeFor()`, `hasAnyCoordinates()`), `Visit` (`customerAddress`, `place()`, `place_label`), `VisitService` (start/finish pakai titik alamat), `RouteBuilder`, `DailyRouteReport` (judul pin pakai `place_label`), `Karyawan/VisitController`, 3 `CustomerController` (`withCount addresses`), `routes/web.php` (`customers.addresses` di admin + karyawan), view: `karyawan/visits/{create,check-out,close,index}`, `visits/{detail,manage}`, 3 `customers/show` + 3 `customers/index`, dashboard karyawan + atasan.
Rute baru: `{admin|karyawan}.customers.addresses.{create,store,edit,update,destroy}`.

WAJIB: jalankan `supabase/14_alamat_customer.sql` SEKALI setelah 13 (atau `php artisan migrate`). Tanpa npm build baru. `php artisan view:clear`.
Status: `php -l` semua file PHP lolos, `x-data` form kunjungan lolos `node`. BELUM dites jalan di Laravel (tanpa composer/DB di sandbox).

Tes: sales buka customer -> Tambah Alamat (label, wilayah, titik peta) -> muncul di daftar + peta; Mulai Kunjungan pilih customer 2 alamat = dropdown alamat muncul, peta A->B pindah ke alamat terpilih; check-in dalam radius alamat 2 lolos, di luar = ditolak dengan nama alamat; check-out pakai titik alamat 2; detail kunjungan tampil "Alamat: label"; hapus alamat yang sudah dikunjungi = ditolak; nonaktifkan = hilang dari dropdown; atasan buka customer bawahan = daftar tanpa tombol; sales lain buka alamat customer orang = 403; customer 1 alamat = form kunjungan sama seperti lama.
Belum / ide lanjut: filter kunjungan per alamat di admin/atasan, kolom alamat di Excel/PDF laporan, import CSV alamat, set alamat tambahan jadi utama, batasi jumlah alamat (kini tanpa batas).

## PENCARIAN DI DROPDOWN (WILAYAH) (2026-12-10) — baru
1. Permintaan user: dropdown wilayah (Provinsi, Kab/Kota, Kecamatan) perlu kolom cari (daftar panjang).
2. Dibuat di `resources/js/glass-select.js` (BUKAN khusus wilayah): semua `<select>` dengan >= 8 opsi otomatis punya kolom cari di panel. Cocok di bagian mana pun teks (case-insensitive), pesan "Tidak ditemukan", panah/Enter/Esc jalan, kolom cari dikosongkan tiap panel dibuka. Fokus otomatis hanya di perangkat mouse (`pointer: fine`). `data-search` = paksa, `data-no-search` = matikan. Font kolom cari 16px (cegah zoom iOS).
3. Efek samping: select lain dengan >= 8 opsi (mis. daftar customer panjang, filter karyawan) juga dapat kolom cari. Ini disengaja.
4. CSS: `.gs-searchbar`, `.gs-search`, `.gs-empty` di `resources/css/app.css`. Dicatat di `design.md` Bagian 3.
5. WAJIB `npm run build` (JS + CSS berubah). Tanpa SQL. `node --check` lolos, BELUM dites di browser.
6. Tes: buka form customer/alamat -> klik Provinsi -> ketik "jawa" = tersaring; ketik ngawur = "Tidak ditemukan"; panah bawah + Enter memilih; Esc menutup; buka lagi = kolom cari kosong; pilih provinsi -> Kab/Kota terisi, cari "malang"; dark mode; HP: tap kolom cari baru keyboard muncul; select <8 opsi (Tujuan kunjungan) TANPA kolom cari.


## KLARIFIKASI PESAN "JAM PULANG TIDAK BOLEH LEBIH AWAL" (2026-12-10)
1. Keluhan: lupa check-out hari sebelumnya, muncul "Jam pulang tidak boleh lebih awal dari jam check-in (HH:MM)" -> terkesan bandingkan dengan check-in hari ini.
2. Cek kode: BUKAN bug. `AttendanceService::forceCheckOut` pakai `$date = $attendance->date` (hari yang terlewat) untuk `$start` (check-in hari itu) DAN `$end` (jam pulang input). Jadi jam yang dibandingkan sama-sama di tanggal absensi lama, bukan hari ini. Jam pulang harus >= jam check-in hari itu.
3. Masalah sebenarnya: pesan tidak menyebut tanggal -> membingungkan. Fix: pesan jadi "Jam pulang untuk {tgl} tidak boleh lebih awal dari jam check-in hari itu (HH:MM)." + teks form `karyawan/attendance/forgot.blade.php` sebut tanggal absensi + "bukan hari ini".
4. Keterbatasan diketahui: shift lewat tengah malam (pulang jam 01:00 hari berikutnya) tidak bisa diisi, karena jam pulang dipaksa di tanggal yang sama. Belum diubah. Opsi: tambah pilihan "pulang hari berikutnya" (end = date+1 bila checkbox dicentang).
5. File diubah: `app/Services/AttendanceService.php`, `resources/views/karyawan/attendance/forgot.blade.php`. Tanpa migrasi. Jalankan `php artisan view:clear`, deploy ulang.
6. Belum dites jalan.

## LUPA CHECK-OUT: TANGGAL + JAM PULANG OTOMATIS (2026-12-10)
1. Permintaan: sistem baca hari realtime, tahu pulang itu hari yang sama / besok / lusa (shift lewat tengah malam).
2. Form `karyawan/attendance/forgot.blade.php`: input `end_time` (jam saja) diganti `end_at` (`datetime-local`). `min` = tanggal+jam check-in, `max` = lebih kecil dari (sekarang, check-in + 24 jam). Label Alpine realtime: "Hari yang sama" / "Besoknya (+1 hari)" / "Lusanya (+2 hari)" dihitung dari tanggal absensi.
3. Controller `Karyawan/AttendanceController::forgot`: validasi `end_at` format `Y-m-d\TH:i`.
4. Service `AttendanceService::forceCheckOut`: `$end` dari `end_at` penuh. Tolak bila < check-in (pesan sebut tanggal+jam), > sekarang, atau > check-in + 24 jam. `work_duration` = selisih menit (benar lintas hari).
5. Batasan: kolom `attendances.check_out` bertipe TIME saja -> tanggal pulang tidak tersimpan, hanya jam. Durasi benar, tampilan admin hanya jam (pulang besok tidak ada penanda "+1"). Ide: tambah kolom `check_out_date` / badge "+1 hari".
6. Tanpa migrasi. `php artisan view:clear`, deploy ulang. BELUM dites jalan.

## BUG "Proses gagal. Coba lagi" LUPA CHECK-OUT (2026-12-10, lanjutan)
1. Gejala: setelah ganti ke `end_at`, simpan lupa check-out tetap "Proses gagal. Coba lagi. Jika berulang, hubungi admin." (catch di `Karyawan/AttendanceController::forgot`).
2. Dugaan penyebab utama: Carbon 3.10.3 (`composer.lock`) -> `diffInMinutes()` return FLOAT (ada pecahan detik, check_in punya detik, jam pulang detik 0). Kolom `attendances.work_duration` = integer di Postgres/Supabase -> insert "40.43..." ditolak (invalid input syntax for type integer). Kemungkinan ini juga penyebab gagal 14:58 sebelumnya, bukan cuma kolom `close_type`.
3. Fix: `(int)` di `AttendanceService::forceCheckOut` (`work_duration`) dan `calculateWorkDuration()` (check-out biasa). Pola sama sudah dipakai di `VisitService` (`(int) ...diffInMinutes`).
4. Cek lain bila masih gagal: (a) `supabase/12_absensi_lupa_checkout.sql` sudah dijalankan (kolom `close_type`, `close_reason`); (b) lihat log error Vercel, cari baris "Attendance forceCheckOut gagal" -> kirim isi pesan.
5. Belum dites jalan.

## PWA UNTUK iOS (2026-12-10)
1. Tujuan: pakai gratis di iPhone tanpa Apple Developer ($99). Cara pakai: Safari -> buka URL Vercel -> Share -> Add to Home Screen. Jalan fullscreen (tanpa bar Safari), ikon di home screen. Wajib Safari (Chrome iOS tidak bisa install PWA, kecuali iOS 16.4+ lewat menu Share Chrome).
2. File baru: `public/manifest.webmanifest` (name "Absensi Sales", standalone, theme #0b1120), `public/sw.js` (cache aset `/build/` + `/icons/` saja; HTML + POST TIDAK di-cache; offline -> halaman "Tidak ada koneksi"), `public/icons/icon-192.png|icon-512.png|icon-maskable-512.png`, `public/apple-touch-icon.png` (ikon PLACEHOLDER gradient + centang, ganti dengan logo asli, ukuran sama).
3. Diubah: `vercel.json` (route `/icons`, `/apple-touch-icon.png`, `/manifest.webmanifest`, `/sw.js` + header; tanpa ini semua jatuh ke Laravel -> 404). `layouts/app.blade.php` + `layouts/guest.blade.php`: link manifest, meta `apple-mobile-web-app-*` (status bar style `black`, bukan translucent, supaya konten tidak ketimpa jam/baterai), apple-touch-icon, register service worker.
4. Batasan iOS PWA: kamera live + GPS jalan (izin tiap kali bisa diminta ulang); tidak ada GPS background; app tidak di App Store; data Safari terpisah dari PWA (login ulang sekali setelah install); iOS bisa hapus cache bila lama tak dipakai; push notif butuh iOS 16.4+ + install ke home screen (belum dibuat).
5. Tes: deploy -> buka di Safari iPhone -> Add to Home Screen -> buka dari ikon -> login -> check-in (kamera + GPS minta izin) -> matikan internet = halaman "Tidak ada koneksi". Bila ikon/judul lama masih muncul, hapus ikon lalu Add lagi.
6. BELUM dites di perangkat. Ide lanjut: logo asli, tombol/banner "Pasang ke Home Screen" khusus iOS, push notifikasi.

## LOGO BARU + FAVICON (2026-12-10)
1. Logo dari user: `Ikon_Penanda_Putih_Minimalis.png` (pin lokasi putih + orang, latar merah #AB011B). File asli RGB dengan sudut hitam (rounded baked) -> sudut diganti merah (flood fill + dilate) untuk ikon full-bleed; versi transparan rounded untuk favicon/logo UI.
2. Dibuat (semua dari logo itu): `public/favicon.ico` (16/32/48, ganti file kosong 0 byte lama), `public/icons/favicon-16.png|favicon-32.png`, `public/icons/icon-192.png|icon-512.png` (full-bleed merah), `public/icons/icon-maskable-512.png` (logo 72% di tengah, safe zone), `public/apple-touch-icon.png` (180, full-bleed; iOS bulatkan sendiri), `public/icons/logo.png` (512 rounded transparan, dipakai di UI).
3. Diubah: `layouts/app.blade.php` + `layouts/guest.blade.php` (link favicon ico/16/32, sebelum link manifest); `components/application-logo.blade.php` (SVG Laravel -> `<img src="/icons/logo.png">`, dipakai di `layouts/navigation` + `layouts/guest`); `public/manifest.webmanifest` (`background_color` #aa011b = splash merah); `public/sw.js` cache `absensi-static-v2` (buang ikon lama yang ter-cache cache-first).
4. Route `/icons/*` dan `/favicon.ico` sudah ada di `vercel.json`, tidak diubah.
5. Tes: deploy -> hard refresh (Ctrl+Shift+R) -> tab browser tampil pin merah; login page + navbar tampil logo baru. iPhone: HAPUS ikon PWA lama lalu Add to Home Screen lagi (iOS cache ikon). Favicon browser sering ter-cache lama, tunggu / tab baru.
6. Belum dites jalan. Ide lanjut: nama app final (`short_name` "Absensi"), banner "Pasang ke Home Screen".

## AUDIT FORM "TAMBAH USER BARU" (2026-12-10)
1. Form = modal di `admin/users/index.blade.php` -> `Admin/UserController::store`. Semua 10 isian tersimpan (fillable `User`): name, email, password (di-hash), phone, employee_id (NIK), position, base_salary, leave_deduction_per_day, role_id, supervisor_id.
2. Terpakai di project: email+password = login (`LoginRequest`, login pakai email, BUKAN NIK). NIK = ditampilkan di banyak laporan (absensi, payroll, kunjungan, cuti, lembur, BBM, pelanggan). Gaji Pokok + Potongan Absen = `PayrollService` (potongan = hari absen x tarif). Peran = menu/akses 3 role. Atasan = `supervisor_id`: atasan hanya lihat customer/kunjungan/pengajuan sales bawahannya.
3. Terpakai lemah (hanya tampil, tanpa logika): Telepon cuma di halaman user (show/edit). Jabatan tampil di halaman user + detail absensi admin + detail lembur atasan. Aman dikosongkan telepon.
4. Catatan: form tidak punya Bonus/bulan, BPJS Kesehatan, BPJS Ketenagakerjaan, Operasional. User baru = 0 semua; isi di menu Gaji (`SalarySettingController`) setelah user dibuat. Gaji Pokok + Jabatan wajib walau peran admin (admin tidak ikut payroll: `staff()` hanya karyawan+atasan).
5. Dropdown Atasan hanya berisi user peran `atasan` (admin tidak bisa jadi atasan).
6. Tidak ada kode diubah.

## HAPUS FIELD JABATAN (2026-12-10)
1. Permintaan: Jabatan (`users.position`) dihapus.
2. Dihapus dari UI + validasi: modal Tambah User + kolom tabel Jabatan (`admin/users/index`, `colspan` 5->4), `admin/users/create`, `admin/users/edit`, `admin/users/show` (judul + daftar bawahan), `admin/attendances/show`, `atasan/overtimes/show` (blok "Position"), `pdf/salary-slip` (baris Jabatan), `Admin/UserController` store + update (validasi `position` + simpan).
3. TIDAK diubah (sengaja, aman): kolom DB `users.position` tetap (nullable, data lama tidak hilang, tanpa SQL Supabase), `User::$fillable` tetap, `UserSeeder` tetap isi `position`. Ingin hapus kolom juga: migrasi `dropColumn('position')` + SQL Supabase + bersihkan fillable + seeder (belum dilakukan).
4. Tes: Tambah User tanpa Jabatan -> sukses; edit user -> tidak error; slip gaji PDF tidak ada baris Jabatan; detail absensi tampil NIK saja. `php artisan view:clear`, deploy ulang. BELUM dites jalan.

## BUG LAPORAN RUTE RINCI (KM + WAKTU PER KUNJUNGAN) ERROR 500 (2026-12-10)
1. Gejala (akun karyawan): Kunjungan -> Laporan rute rinci -> 500 `Carbon\Exceptions\InvalidFormatException: Could not parse '2026-12-10 2026-12-10 09:47:41' ... Double date specification`, di `App\Services\DailyRouteReport` baris 35.
2. Penyebab: `Attendance` cast `check_in` / `check_out` = `datetime:H:i` -> mengembalikan objek Carbon (tanggal HARI INI + jam). Kode `Carbon::parse($date . ' ' . $attendance->check_in)` menyambung string tanggal + string datetime penuh = tanggal ganda. Pola sama dengan bug lama di `AttendanceService::forceCheckOut` yang sudah pakai `getRawOriginal`.
3. Fix: `DailyRouteReport` baris check-in + check-out pakai `$attendance->getRawOriginal('check_in'|'check_out')` (string jam murni). Sekaligus benar untuk tanggal lampau (sebelumnya jam jatuh ke tanggal hari ini).
4. Cek lain: tidak ada penyambungan `tanggal . ' ' . check_in` lain di `app/` + `resources/views`. Pemakaian lain hanya `Carbon::parse($x->check_in)->format('H:i')` = aman.
5. Aturan: JANGAN sambung `$attendance->check_in` ke string tanggal; pakai `getRawOriginal()`.
6. BELUM dites jalan. Tes: karyawan sudah check-in + ada kunjungan -> laporan rute rinci tanggal hari ini + tanggal lampau tampil; admin + atasan juga (`VisitRouteReportController`).

## PESAN "Check-in kerja dulu (dan belum check-out)..." DARI MENU CUSTOMER (2026-12-10)
1. Gejala: Customer -> Action "Kunjungan" -> pindah ke halaman Absensi + popup "Gagal! Check-in kerja dulu (dan belum check-out) sebelum mulai kunjungan."
2. Bukan bug: aturan bisnis (lihat ringkasan awal point.md) = kunjungan hanya boleh bila hari ini SUDAH check-in kerja DAN BELUM check-out kerja. Guard di `Karyawan/VisitController::create` (+ `VisitService::start` sebagai server cek final).
3. Masalah: satu pesan untuk dua kondisi berbeda -> bingung. Fix: pisah pesan. Belum check-in: "Kamu belum check-in kerja hari ini. Check-in dulu di menu Absensi, baru bisa mulai kunjungan." Sudah check-out: "Kamu sudah check-out kerja hari ini, jadi tidak bisa mulai kunjungan baru."
4. Tidak diubah: aturan itu sendiri. Ide lanjut (belum dibuat): tombol "Kunjungan" di daftar customer disembunyikan/abu-abu bila belum bisa mulai, + tombol cepat "Check-in kerja" di popup.
5. File: `app/Http/Controllers/Karyawan/VisitController.php`. Tanpa migrasi. BELUM dites jalan.

## TOMBOL KUNJUNGAN ABU-ABU + CHECK-IN CEPAT (2026-12-10)
1. Daftar customer sales (`karyawan/customers/index`): tombol sesuai status absensi hari ini (`CustomerController::index` -> `$visitState`). `ok` = "Kunjungan" normal. `need_checkin` = abu-abu "Check-in dulu" -> `check-in?customer=ID`. `checked_out` = "Kunjungan" redup, tidak bisa diklik (tooltip "Sudah check-out kerja hari ini").
2. Form check-in kerja (`AttendanceController::checkInForm`): terima `?customer=ID`, dropdown "Kunjungan pertama" langsung terpilih (hanya bila customer boleh dikunjungi). Setelah check-in alur lama jalan: redirect ke form mulai kunjungan customer itu (`first_customer_id`).
3. Popup error "belum check-in" (`VisitController::create`): kirim flash `error_action` (label "Check-in kerja sekarang" + url check-in dengan customer). `layouts/app.blade.php` SweetAlert: bila `error_action` ada, muncul tombol aksi + "Tutup"; klik aksi = pindah ke form check-in. Pesan lain tetap tombol OK biasa.
4. Pakai `my_route_name()` jadi jalan juga untuk atasan (`atasan.saya.*`); tombol daftar customer hanya di menu sales.
5. File: `Karyawan/CustomerController`, `Karyawan/AttendanceController`, `Karyawan/VisitController`, `karyawan/customers/index`, `karyawan/attendance/check-in`, `layouts/app`. Tanpa migrasi. `php artisan view:clear`. BELUM dites jalan.
6. Belum: halaman customer show + `_addresses` masih tombol Kunjungan biasa (guard server tetap jalan + popup aksi).

## SEMUA TOMBOL INTERAKTIF: HOVER + TEKAN (2026-12-10)
1. Permintaan: tombol tidak statis, ada efek saat disentuh/hover.
2. Sudah ada sebelumnya (desktop saja): hover `.btn-primary`, `.act-btn`, `.login-btn`, nav sidebar, baris tabel. Belum ada: efek tekan (`:active`), hover `.btn-glass`, tombol Tailwind berwarna (`bg-red-600` dll), fokus keyboard, state disabled, tap highlight.
3. Ditambah di akhir `resources/css/app.css` (blok "INTERAKSI TOMBOL"): (a) transisi halus semua tombol; (b) hover (hanya `@media (hover: hover)` supaya tidak nyangkut di layar sentuh): `.btn-glass` naik + glow, `.btn-primary` glow kuat, tombol berwarna terang + naik; (c) `:active` untuk sentuh + klik: mengecil `scale(0.96)` + gelap sedikit; (d) `:focus-visible` ring biru untuk keyboard; (e) `:disabled` / `aria-disabled="true"`: redup, tanpa efek; (f) `prefers-reduced-motion`: efek gerak dimatikan; (g) `-webkit-tap-highlight-color` biru lembut + `touch-action: manipulation` (hilang delay 300ms).
4. `resources/js/app.js`: listener `touchstart` kosong, wajib supaya `:active` jalan di iOS Safari / PWA.
5. `karyawan/customers/index`: tombol "Kunjungan" redup (sudah check-out) diberi `aria-disabled="true"` agar tidak ikut efek hover.
6. Perlu build ulang aset (`npm run build`, Vercel jalan otomatis saat deploy). Hard refresh / hapus ikon PWA tidak perlu; service worker cache `/build/` berhash nama file, otomatis ganti. BELUM dites di perangkat.

## AUDIT KE-2 TOMBOL INTERAKTIF (2026-12-10)
1. Dicek ulang semua elemen klik di `resources/views`: `<button>` (semua kena blok awal), `.btn-primary/.btn-glass/.act-btn` + tab (bbm/cuti/settings = btn-*), tombol sidebar/avatar/tema, popup SweetAlert (tombol di dalam `body.glass-app`), pemilih tanggal/select kustom (`.gs-*`, `.gp-*` = button).
2. Terlewat lalu ditambah (blok kedua di akhir `app.css`): kartu link dashboard `a.glass-card-hover` (tekan), baris link `hover:opacity-80`, link teks `hover:underline` (tekan = redup), item dropdown profil (`hover:bg-primary/10` + tekan), pagination bawaan Laravel (pill + hover + tekan), hover border `.glass-input`, cursor checkbox/radio/select/label, tombol "Pilih file" pada `input[type=file]` (BBM struk, lampiran cuti), tombol zoom peta Leaflet (tekan).
3. Tidak ada `input type=submit/button`, `role=button`, atau `summary` di views. Elemen klik non-button hanya backdrop (tutup sidebar/dropdown) = memang tidak perlu efek.
4. Hover tetap hanya `@media (hover: hover)`. `prefers-reduced-motion` dihormati.
5. Perlu `npm run build` (Vercel otomatis). BELUM dites di perangkat.

## ISTILAH BARU: MULAI KERJA / SELESAI KERJA (2026-12-10)
1. Permintaan: check-in/out harian = "Mulai Kerja" / "Selesai Kerja". "Check-in" / "Check-out" HANYA untuk kunjungan ke customer.
2. Alur: Mulai Kerja (foto+GPS, 1x/hari) -> per customer: Check-in kunjungan -> Check-out kunjungan (radius dicek) -> Selesai Kerja (kunjungan berjalan ditutup otomatis).
3. Yang diganti (teks tampilan saja): menu/tombol Absensi ("Mulai Kerja", "Selesai Kerja"), header halaman, tombol submit ("Mulai Kerja Sekarang"/"Selesai Kerja Sekarang"), dasbor sales + atasan, label kolom (admin absensi: "Mulai Kerja"/"Selesai Kerja"; tim/rekap: "Mulai"/"Selesai"), PDF absensi, detail absensi admin (lokasi/foto), status "Belum mulai kerja", banner lupa ("Kamu lupa selesai kerja", tombol "isi jam selesai", form "Lupa Selesai Kerja", "Simpan jam selesai"), pesan error/sukses (`AttendanceService`, `AttendanceController`, `VisitService`, `VisitController`), legenda peta + judul titik rute ("Mulai kerja"/"Selesai kerja", `RouteBuilder`), tombol customer ("Mulai kerja dulu"), popup aksi ("Mulai kerja sekarang"), teks Fuel audit.
4. Cap foto (stempel di gambar): absensi = "MULAI KERJA" / "SELESAI KERJA"; kunjungan = "CHECK-IN" / "CHECK-OUT" (sebelumnya "VISIT IN/OUT"). Foto lama tetap cap lama. Default komponen `capture-form` + `capture-form.js` = "MULAI KERJA".
5. TIDAK diubah (sengaja): nama route (`attendance.check-in`...), kolom DB (`check_in`, `check_out`), nama method/variabel, nama file view, komentar kode. "Lupa check-out" untuk KUNJUNGAN tetap (tombol, badge, filter, kolom rekap). Data lama di DB: `close_reason` "Ditutup otomatis saat check-out kerja" tetap teks lama; baris baru pakai "selesai kerja".
6. BELUM dites jalan. `php artisan view:clear` + `npm run build` (js diubah), deploy ulang.


## PDF KUNJUNGAN PER SALES + PETA STATIS (2026-12-14) — SUDAH DIKODE, BELUM DITES DI APP
Keputusan user: header tabel + elemen ikut design.md (aksen #4a90e2 -> #6366f1); isi tabel cukup ganti font (DejaVu Sans, Outfit tidak ada TTF). Laporan pertama = kunjungan per sales. Peta rute ikut masuk PDF sebagai gambar dengan titik.
File baru:
- `app/Services/StaticMapImage.php` — tempel tile OSM jadi PNG (GD), garis rute OSRM (fallback garis lurus), pin bernomor A,B,C (hijau mulai, biru kunjungan, oranye luar lokasi, abu selesai). Tile di-cache 14 hari. Gagal/GD mati = return null, PDF tetap jadi tanpa peta. Lulus tes lokal dengan tile palsu.
- `app/Services/VisitSalesReport.php` — data per hari + ringkasan; peta dibatasi `PDF_MAP_MAX` (default 5 hari) dan `PDF_MAP_BUDGET` (12 detik) agar tidak kena timeout Vercel.
- `app/Http/Controllers/VisitSalesReportController.php` — route `*.visits.sales-report` di 4 grup (admin, atasan, atasan.saya, karyawan). Param `user_id` (wajib admin/atasan), `from`, `to` (default awal bulan - hari ini, maks 31 hari). Atasan hanya bawahan, admin semua.
- `app/Support/PdfFooter.php` — footer "Hal X / Y" tanpa enable_php Dompdf (reusable untuk laporan lain).
- `resources/views/pdf/layouts/report.blade.php` — layout induk PDF (band header, KPI, seksi, tabel, badge). Laporan lain tinggal extend.
- `resources/views/reports/visit-sales-pdf.blade.php` — isi laporan.
- `config/services.php` — blok `static_map` (env: `PDF_MAP_TILE_URL`, `PDF_MAP_USER_AGENT`, `PDF_MAP_MAX`, `PDF_MAP_BUDGET`).
Diubah: `routes/web.php` (4 route), `visits/manage.blade.php` + `karyawan/visits/index.blade.php` (tombol "Unduh PDF + peta").
Catatan/risiko:
- Tile OSM publik ada batas pemakaian; trafik besar = set `PDF_MAP_TILE_URL` ke provider sendiri.
- Domain tile + OSRM harus terjangkau dari Vercel. Cek `maxDuration` fungsi di `vercel.json` (PDF + peta bisa 5-15 detik).
- Cek GD aktif di `vercel-php` (tanpa GD = PDF tanpa peta, ada catatan).
- Tes: login admin -> Kunjungan -> pilih sales + rentang -> Unduh PDF; ulang sebagai atasan (bawahan lain = 403) dan karyawan.
Berikutnya: pindahkan PDF lama (absensi, izin, rute, BBM, slip) ke layout `pdf.layouts.report`; hapus `reports/overtime-pdf` yatim; PDF Customers + rekap Payroll.

## SEMUA PDF LAMA PINDAH KE LAYOUT BARU (2026-12-14) — SUDAH DIKODE, RENDER DITES LOKAL
Dites render Dompdf nyata (vendor dari composer.lock, data palsu) -> PDF jadi, tampilan dicek lewat gambar. Belum dites dengan data + DB asli.
Layout: `pdf/layouts/report.blade.php` (+ partial `pdf/partials/band.blade.php`). Child pakai `@extends`, `@section('title'|'subtitle'|'content')`; `@section('no_band','1')` bila band diulang manual (slip).
Sudah pindah: `reports/attendance-pdf` (kolom Terlambat dibuang, jam kerja sudah dihapus), `leave-pdf`, `route-pdf` (+ gambar peta, 1100x250), `fuel-audit-pdf`, `fuel-recap-pdf`, `pdf/salary-slip` (1 band per slip, tanpa footer halaman). Tiap laporan ada kartu KPI di atas tabel.
Controller: `Admin/ReportController` (absensi portrait, izin landscape), `Admin/FuelClaimController` (audit landscape, rekap portrait), `VisitRouteReportController` (inject `StaticMapImage`), semua panggil `PdfFooter::apply`. Atasan extend Admin report, ikut otomatis.
Dihapus: `reports/overtime-pdf` (yatim).
Gaya tabel: header `#4a90e2` + garis bawah `#6366f1`, zebra `#f6f9fe`, badge status, `.pin` bernomor. Class pembantu: `.c .r .nowrap .muted .badge b-green|amber|red|blue .kpi .section .kv .total .group .sign .page-break`.
Catatan: Dompdf tidak dukung gradient CSS -> dua warna solid. Font DejaVu Sans (Outfit butuh TTF).
Berikutnya: PDF Customers, rekap Payroll semua user, rekap kunjungan per sales (banyak sales sekaligus); tes semua tombol Unduh di app asli.

## UNDUH SLIP PER JENIS DI DAFTAR PAYROLL (2026-12-14) — SUDAH DIKODE
- Backend sudah dari dulu: `GET .../payrolls/{payroll}/download?slip=gaji|operasional|bonus` (tanpa `slip` = ketiganya, 1 halaman per slip). `PayrollService::generateSlipPdf`, nama file `slip-{jenis}-{NIK}-{periode}.pdf`.
- Halaman detail (admin + karyawan) sudah punya tombol per slip + "Unduh semua".
- BARU: daftar payroll admin (`admin/payrolls/index`) dan karyawan (`karyawan/payroll/index`) kini punya tombol Gaji / Operasional / Bonus / Semua per baris. Tanpa route atau controller baru.
- Atasan tidak punya menu payroll sendiri (route payroll hanya admin + karyawan).

## REDESIGN HALAMAN PAYROLL ADMIN (2026-12-14) — SUDAH DIKODE, RENDER DITES LOKAL (data palsu)
Referensi user = 2 gambar contoh (tabel per sales + kartu rekap). Semua contoh, bukan spesifikasi ketat.
- Kartu rekap (11): Total Sales (+ periode), Biaya Operasional, Gaji Bulanan, Bonus, Total Keseluruhan (sebelum potongan), Rata-rata Hari Hadir, Total Kunjungan, Potongan Absen, BPJS Kesehatan, BPJS Ketenagakerjaan, Total Gaji Bersih. Angka = semua baris yang lolos filter (bukan hanya halaman 1). Gaya ikut design.md (glass-panel liquid-card, chip ikon gradient, pill).
- Tabel: Nama Sales (avatar + NIK, klik = detail/koreksi), Hari Kerja, Hadir (pill), Total Kunjungan, Biaya Operasional, Gaji Bulanan, Bonus, Total Gaji, Potongan Absen, BPJS Kesehatan, BPJS TK, Total Potongan, Gaji Bersih, Slip (chip Operasional / Bulanan / Bonus + link Unduh semua). Paginasi 25.
- Rumus: Total Gaji = base_salary + operational_allowance + bonus (accessor `Payroll::gross`). Total Potongan = leave_deduction + bpjs_kesehatan + bpjs_ketenagakerjaan (`Payroll::total_deduction`). Gaji Bersih = `total_salary` (= computeTotal).
- Total Kunjungan = count `visits.visit_date` dalam rentang periode payroll, satu query grup (`PayrollController::visitCounts`).
- Kode: `PayrollService::recap()`, `PayrollController::index` (rewrite), accessor di model Payroll, CSS baru `.act-ok` (chip emerald, `resources/css/app.css` -> perlu `npm run build`/redeploy).
- PPh 21 TIDAK ADA di sistem (contoh gambar punya). Belum dibuat: butuh kolom `users.pph21` + `payrolls.pph21` + SQL Supabase + ubah computeTotal/slip. Opsi: isi manual per user (seperti BPJS). Hitung otomatis pajak = urusan aturan pajak, perlu keputusan user/akuntan. Tanyakan user.
- Sort "Total tertinggi/terendah" diganti label "Gaji bersih tertinggi/terendah".

## CEK: PDF KUNJUNGAN + PETA RUTE A-B-C (2026-12-15) — hanya cek, tanpa ubah kode
1. Pertanyaan user: menu Kunjungan bisa download PDF berisi "sales A, tanggal sekian, peta titik A -> B -> C"? JAWAB: SUDAH ADA (lihat bagian "PDF KUNJUNGAN PER SALES + PETA STATIS" 2026-12-14).
2. Tombol "Unduh PDF + peta": `visits/manage.blade.php` (admin + atasan) dan `karyawan/visits/index.blade.php` (sales). Di admin/atasan tombol MUNCUL hanya bila filter Sales (`user_id`) sudah dipilih. Tanpa pilih sales = tombol tidak ada.
3. Isi PDF per hari: judul tanggal, peta (pin A,B,C urut + garis rute OSRM), tabel Titik/Customer/Tujuan/Masuk/Keluar/Durasi/Status. Rentang maks 31 hari.
4. Batas: peta hanya `PDF_MAP_MAX` (default 5) hari pertama + waktu `PDF_MAP_BUDGET` 12 dtk; sisanya tabel tanpa peta (ada catatan di PDF). `vercel.json` belum set `maxDuration` -> risiko timeout. Titik peta = lokasi check-in kunjungan saja; "jarak (garis lurus)" di judul hari beda dengan jarak jalan di Laporan Rute Rinci.
5. Belum dites jalan di app asli.

## FILTER KUNJUNGAN ADMIN/ATASAN: TANGGAL PETA DIGABUNG KE DARI-SAMPAI (2026-12-15) — SUDAH DIKODE, BELUM DITES
1. Permintaan user: kolom "Tanggal (untuk peta rute)" dibuang, digabung ke Dari + Sampai.
2. Aturan peta: Dari = Sampai (satu hari) + satu sales = rute A,B,C + garis + tombol Laporan rute rinci. Dari = Sampai tanpa sales = peta semua sales warna per sales. Rentang banyak hari + satu sales = pin urut waktu TANPA garis (maks 300 titik, `RouteBuilder::forVisits`, sama seperti menu sales). Rentang banyak hari tanpa sales = tidak ada peta (tabel + rekap saja). Atasan: sales di luar bawahan = tanpa peta.
3. Param lama `date` (link dari dashboard insights, detail absensi) tetap jalan: di controller diubah jadi from = to = date.
4. Tombol Unduh PDF + peta: hanya pakai from/to. Hanya from atau hanya to: controller PDF isi default (to = hari ini / from = awal bulan).
5. File: `Admin/VisitController`, `Atasan/VisitController`, `visits/manage.blade.php`. Tanpa SQL, tanpa npm build. `php artisan view:clear`.
6. Tes: Dari = Sampai + sales = rute; tanpa sales = peta berwarna + legend; Dari 1 Des Sampai 10 Des + sales = pin tanpa garis; rentang tanpa sales = tanpa peta; klik tanggal kalender heatmap dashboard (param `date`) = peta harian; atasan bawahan saja; PDF ikut rentang.

## BUG PETA TIDAK MUNCUL DI PDF (2026-12-15) — DIAGNOSA, SUDAH DIKODE, BELUM DITES
1. Gejala: `laporan-kunjungan-testa-2026-12-09_2026-12-09.pdf` + `laporan-rute-testa-2026-12-09.pdf` tidak ada gambar peta (dicek: `pdfimages -list` kosong; legenda warna juga hilang = `$map` null di kedua PDF).
2. Kode peta (`StaticMapImage::render`) return null diam-diam bila: (a) ekstensi GD mati, (b) tile OSM tidak terambil (timeout / HTTP error / blokir dari Vercel), (c) exception. Penyebab pasti BELUM diketahui, dugaan terkuat (a) GD tidak ada di `vercel-php` (point.md lama sudah catat "cek GD aktif").
3. Perubahan: `StaticMapImage::$error` menyimpan alasan; PDF kini menulis "Peta tidak dibuat: <alasan>" (kunjungan sales: di catatan bawah; rute: di bawah KPI). Juga `Log::warning('StaticMapImage: ...')` ke log Vercel.
4. File: `Services/StaticMapImage`, `Services/VisitSalesReport`, `VisitRouteReportController`, `reports/visit-sales-pdf`, `reports/route-pdf`. Tanpa SQL. `php artisan view:clear`.
5. Langkah: deploy, unduh PDF lagi, baca alasannya. "GD tidak aktif" = ganti runtime/ubah cara render (mis. SVG -> bukan GD, atau layanan peta statis eksternal). "HTTP 403/429" = tile OSM memblokir, set `PDF_MAP_TILE_URL` ke provider sendiri. "timeout" = server tile tidak terjangkau dari Vercel.

## PETA PDF TANPA GD: PETA SKEMA SVG (2026-12-15) — SUDAH DIKODE, RENDER DITES LOKAL
1. Hasil unduh PDF Testa di produksi: "Peta tidak dibuat: ekstensi GD PHP tidak aktif di server." -> GD TIDAK ADA di `vercel-php`. Berdampak juga ke `PhotoStampService` (cap foto server) -> kemungkinan jatuh ke cadangan cap browser; cek terpisah.
2. Perbaikan: `StaticMapImage::render()` kini, bila GD mati, membuat peta skema SVG (`renderSvg` + `buildSvg`, tanpa GD, tanpa tile): latar + grid, garis rute (OSRM bila ada, garis lurus bila tidak), pin bernomor berwarna (hijau mulai, biru kunjungan, oranye luar lokasi, abu selesai), skala jarak, teks "Peta skema (tanpa peta dasar)". Titik kembar digeser mendatar supaya A dan B sama-sama terbaca. Zoom otomatis, minimal ±250 m.
3. Jalur GD (tile OSM) tetap ada dan dipakai otomatis bila GD aktif.
4. Dites lokal: PHP 8.3 TANPA GD + Dompdf 3.1.4 (versi composer.lock) -> `<img src="data:image/svg+xml;base64,...">` tampil benar (2 titik kembar, rute 4 titik dengan garis). BELUM dites dengan data + OSRM di Vercel.
5. Keterbatasan: tanpa peta dasar (jalan/nama tempat). Untuk peta dasar asli tanpa GD butuh layanan peta statis eksternal (API key / biaya) atau minta Vercel runtime lain; belum diputuskan.
6. File: `Services/StaticMapImage`, `Services/VisitSalesReport`, `VisitRouteReportController`, `reports/visit-sales-pdf`, `reports/route-pdf`. Tanpa SQL, tanpa npm build. `php artisan view:clear`.
7. Teks legenda PDF masih "Hijau = mulai kerja ..." (benar untuk SVG juga).

## PETA DASAR TANPA GD: TILE JPEG DI DALAM SVG (2026-12-15) — SUDAH DIKODE, RENDER DITES LOKAL (tile palsu)
1. Pertanyaan user: GD bisa diaktifkan? JAWAB: TIDAK lewat config. `vercel-php` = runtime dengan daftar ekstensi tetap (hanya `php.ini` yang bisa dioverride, tidak bisa menambah ekstensi). GD tidak ada (terbukti dari pesan PDF).
2. Temuan tes lokal (PHP 8.3 tanpa GD + Dompdf 3.1.4): Dompdf TOLAK semua PNG tanpa GD (`The PHP GD extension is required`, exception = PDF gagal total). JPEG jalan, termasuk `<image>` JPEG di dalam SVG. `clip-path` SVG TIDAK didukung php-svg-lib (gambar bocor keluar kotak).
3. Solusi: tanpa GD, `StaticMapImage::renderSvg` ambil tile JPEG (`services.static_map.jpeg_tile_url`), tempel sebagai `<image>` base64 di SVG + garis rute + pin + skala + atribusi. Kanvas = kelipatan tile utuh (1024x512 untuk laporan kunjungan portrait, 1024x256 untuk laporan rute) lewat `tileWindow()` supaya tile tidak bocor. Hanya body diawali `FFD8` (JPEG) yang dipakai; PNG/ gagal fetch -> otomatis jatuh ke peta skema polos (tidak crash). Cache tile kini per template URL.
4. Env baru: `PDF_MAP_JPEG_TILE_URL` (bawaan Esri World Street Map `https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}`), `PDF_MAP_JPEG_ATTRIBUTION` (bawaan "Esri, HERE, Garmin, (c) OpenStreetMap contributors"). Kosongkan URL = peta skema polos. Produksi/komersial: cek ketentuan Esri, atau pakai provider berkunci yang punya tile `.jpg` (Mapbox, MapTiler, dll).
5. BELUM dites: ambil tile dari Vercel ke server tile asli (sandbox tanpa akses). Jika Esri memblokir/PNG -> PDF tampil peta skema polos (aman). Format tile Esri diasumsikan JPEG.
6. File: `Services/StaticMapImage`, `config/services.php` (+ 5 file diagnosa sebelumnya). Tanpa SQL. `php artisan config:clear` + `view:clear`.
7. Opsi lain bila ingin peta dasar tanpa batasan: pindah runtime yang punya GD, atau cetak dari browser.

## HASIL TES PRODUKSI PETA ESRI + PUSATKAN PIN (2026-12-15)
1. PDF Testa di produksi: peta dasar Esri MUNCUL (jalan, nama jalan, skala 200 m, atribusi). Berarti Vercel bisa ambil tile Esri JPEG dan pipeline SVG + tile jalan di server asli.
2. Masalah: pin A,B menempel di pojok kiri atas peta (jendela tile dipilih dari tepi, bukan tengah). Fix: `StaticMapImage::tileWindow()` kini pakai `bestTileStart()` = pilih awal tile yang memaksimalkan margin ke tepi (titik mendekati tengah). Dites lokal: titik kembar kini di tengah. BELUM dites ulang di produksi.
3. Catatan: A (mulai kerja) dan B (kunjungan) koordinatnya sama -> tidak ada garis rute, pin digeser berdampingan. Normal untuk data tes.
4. File: `Services/StaticMapImage`. Tanpa SQL. Deploy + unduh PDF lagi.

## TAB BAR BAWAH DI HP (2026-12-23)
1. Permintaan: di browser HP sidebar jadi tombol per menu di bagian bawah.
2. Layar < 768px: drawer + tombol hamburger DIHAPUS, diganti tab bar bawah (ikon + label, semua menu, geser samping, menu aktif otomatis di tengah). Tersembunyi saat keyboard HP terbuka. Aman untuk safe area iPhone (`viewport-fit=cover`). Desktop/tablet >= 768px tidak berubah.
3. File: `layouts/app.blade.php`, `resources/css/app.css` (`.mobile-tabbar`, `.mobile-main`), `resources/js/app.js`, `design.md`. Menu tetap dari `layouts/sidebar/{role}`. Tanpa SQL.
4. WAJIB `npm run build` (Vercel otomatis saat deploy) + `php artisan view:clear`.
5. BELUM dites di HP asli. Opsi lanjutan: 4 menu utama + tombol "Lainnya".

## RAPIKAN HALAMAN DI HP (2026-12-23)
1. Semua tabel di layar < 768px jadi kartu (label kolom di atas nilai), tanpa geser samping: `resources/js/mobile-tables.js` + CSS `.m-cards`. Tabel payroll admin tetap pakai `.pay-table` lama.
2. Header HP: judul halaman rata kiri, tidak terpotong lagi.
3. Dites di sandbox: app Laravel jalan + Postgres + data contoh, lebar 360px, 3 role. BELUM dites di HP asli.
4. Perlu `npm run build` + `php artisan view:clear`.
5. Fix kecil: tombol header detail user turun baris (`admin/users/show`).
6. SELESAI (2026-12-23): field "Tanggal (untuk peta rute)" dihapus dari Visits admin + atasan. Peta tampil bila Dari = Sampai. Link lama `?date=` tetap jalan. File: `Concerns/NormalizesVisitDate.php`, 2 `VisitController`, `visits/manage.blade.php`. Tanpa SQL. Catatan 2026-12-15 ternyata belum ada di zip; cek catatan lain terhadap kode repo sebelum timpa.

## FIX SIDEBAR DOBEL DI LAPTOP (2026-12-23)
1. Bug: tab bar bawah ikut tampil di layar >= 768px (CSS `display:flex` menimpa `md:hidden`). Fix: media query di akhir `resources/css/app.css`.
2. Gabung filter tanggal Kunjungan: DITUNDA (permintaan user), kode belum diubah.

## FITUR PENGUMUMAN (2026-12-23)
1. Admin: menu "Pengumuman" (`/admin/announcements`): tambah banyak, edit, hapus, sembunyikan; keterangan + 1 PDF per pengumuman (maks 4 MB, batas Vercel).
2. Sales (role karyawan): tampil paling atas Dasbor (10 terbaru yang aktif), tombol buka PDF. Atasan TIDAK menampilkan (belum diminta).
3. File: model `Announcement`, `Admin/AnnouncementController`, view `admin/announcements/index`, `karyawan/dashboard`, sidebar admin, `routes/web.php`, migration `2026_12_23_100000`.
4. WAJIB jalankan `supabase/16_pengumuman.sql` SEBELUM deploy, lalu `php artisan view:clear`.
5. PDF di disk `supabase` (URL publik, sama seperti lampiran izin).

## KLAIM BBM HANYA ATASAN (2026-12-23)
1. Menu + route `karyawan.bbm.*` dihapus (sales buka `/karyawan/bbm` = 404). Atasan tetap lewat `atasan.saya.bbm.*`, admin tetap review.
2. Pengaturan > Kendaraan: pemakai hanya atasan (atau kosong). Kendaraan lama milik sales: ganti pemakai saat diedit.
3. Klaim lama sales TIDAK dihapus, tetap ada di admin (yang pending masih bisa ditolak/disetujui).
4. Controller + view tetap di folder `Karyawan` (dipakai atasan). Tanpa SQL baru. `php artisan view:clear` + `route:clear`.
5b. Tombol dokumen pengumuman hanya nama file (tanpa awalan "PDF:" / "Buka PDF:"), admin + sales (2026-12-23).

## BUILD APK (2026-12-23)
- Tool: Website 2 APK Builder Pro 4.2. URL https://soojinabsales.vercel.app, pilih https://, Portrait, GPS Prompt ON, izin Camera + Location, Zoom OFF, Cache Default. Simpan keystore.
- Wajib tes di HP: kamera live, GPS, upload PDF, buka PDF. Bila kamera gagal: pakai PWABuilder (app sudah PWA).

## DATA JADI 1 BARIS DI HP (2026-12-23)
1. Semua tabel di HP: 1 baris per data (kolom pertama + status), detail + tombol LANGSUNG tampil (tanpa ketuk, revisi user 2026-12-23). Tabel payroll admin (`.pay-table`) tidak diubah. Desktop tetap.
2. File: `resources/js/mobile-tables.js`, `resources/css/app.css`. Perlu `npm run build`.

## JAM KERJA + DOKTER AKTIF DI LAPORAN (2026-12-24)
1. Permintaan: laporan untuk penilaian admin + atasan memuat durasi kerja (jam), jumlah kunjungan, jumlah dokter aktif.
2. PDF laporan kunjungan per sales: kartu "Dokter aktif" (ganti "Customer unik") + "Jam kerja"; "Total durasi" jadi "Durasi kunjungan"; judul tiap hari tampil jam kerja.
3. Menu Kunjungan admin + atasan, tabel Rekap per sales: kolom "Dokter aktif" + "Jam kerja". Jam kerja ikut filter tanggal saja.
4. ASUMSI (konfirmasi user): dokter aktif = customer berbeda yang dikunjungi pada periode. PDF juga tulis jumlah customer aktif terdaftar atas nama sales. Jam kerja = `attendances.work_duration`; hari tanpa check-out tidak dihitung; hari lupa check-out yang diisi manual ikut dihitung.
5. Hari ada absensi tapi tanpa kunjungan: jam kerja masuk total PDF, tidak punya blok harian. Sales tanpa kunjungan tidak muncul di rekap.
6. File: `Models/Attendance` (`workMinutesPerUser`), `Services/VisitSalesReport`, 2 `VisitController`, `reports/visit-sales-pdf`, `visits/manage`. Tanpa SQL, tanpa npm build. `php artisan view:clear`.
7. Dites lokal (Postgres): rekap kunjungan admin + atasan dan PDF tampil jam kerja.

## LOGIN PAKAI USERNAME (2026-12-24)
1. Login = username + kata sandi (email tidak bisa dipakai login). Huruf besar/kecil diabaikan.
2. Kolom baru `users.username` (unik). Username awal = bagian email sebelum "@"; kembar / < 3 huruf = ditambah `_id`.
3. Admin isi/ubah username di Users (popup tambah, form edit, detail). Aturan: 3-50 karakter, a-z 0-9 . _ -
4. Email tetap wajib diisi (dipakai reset kata sandi).
5. File: `LoginRequest`, `auth/login`, `User`, `Admin/UserController`, view `admin/users/*`, `UserSeeder`, `lang/id/validation.php`.
6. URUTAN DEPLOY: jalankan `supabase/17_username.sql` di SQL Editor DULU (catat daftar username yang tampil), baru deploy, lalu `php artisan view:clear`. Urutan terbalik = semua gagal login.
7. Dites lokal (Laravel + Postgres): login, tambah/edit user, username kembar ditolak, SQL 01-17, migrasi + seed. BELUM dites di Vercel/Supabase asli.
8. Temuan, BELUM diubah: route `/register` terbuka untuk umum. Disarankan dimatikan (menunggu persetujuan).

## EMAIL + NIK OPSIONAL SAAT TAMBAH USER (2026-12-24)
1. Email boleh kosong. NIK boleh kosong = dibuat otomatis.
2. NIK otomatis: ikut awalan + jumlah digit NIK user terbaru, nomor tertinggi berawalan sama + 1 (EMP004 -> EMP005). Belum ada = EMP001. Edit dengan NIK dikosongkan = NIK lama tetap.
3. User tanpa email tidak bisa reset kata sandi sendiri; admin yang ganti di menu Users.
4. File: `User::nextEmployeeId()`, `Admin/UserController`, view `admin/users/*`, `ConfirmablePasswordController` (konfirmasi sandi pakai username).
5. SQL `supabase/18_email_opsional.sql` setelah 17, sebelum deploy.
6. Dites lokal (Laravel + Postgres). BELUM di Vercel/Supabase asli.
7. `/register` masih terbuka, menunggu keputusan user.

## REGISTER UMUM DIHAPUS (2026-12-24)
1. Route `/register` (GET + POST), `RegisteredUserController`, view `auth/register` dihapus. Akun baru hanya dibuat admin di menu Users. Poin "`/register` masih terbuka" di atas sudah selesai.
2. Tanpa SQL. Setelah deploy: `php artisan route:clear` + `view:clear`.
3. Cek akun asing lama di Supabase: `SELECT id, name, email, username, created_at FROM users WHERE role_id IS NULL;`

## URUTAN SIDEBAR ADMIN (2026-12-28)
1. Permintaan user (gambar bernomor): Dasbor, Absensi, Kunjungan, Customer, Pengumuman, Klaim BBM, Izin, Cuti, Payroll, Laporan, User, Log Audit, Pengaturan.
2. File: `resources/views/layouts/sidebar/admin.blade.php` (cuma pindah urutan). Dipakai sidebar desktop + tab bar HP, jadi keduanya ikut berubah.
3. Atasan + karyawan tidak diubah. Tanpa SQL, tanpa npm build. Setelah deploy: `php artisan view:clear`. Belum dites jalan.

## PENILAIAN KINERJA DI DASHBOARD (2026-12-28)
1. Dashboard admin (semua sales), atasan (bawahan), sales (diri sendiri): jam kerja, jumlah kunjungan, dokter aktif, skor 0-100, per bulan (`?kpi=-1` = bulan lalu).
2. ASUMSI (belum dikonfirmasi user): bobot sama; tiap komponen = aktual/target, maks 100. Target default 160 jam, 100 kunjungan, 40 dokter; diubah admin di Pengaturan. Predikat: >=85 Sangat Baik, >=70 Baik, >=50 Cukup, sisanya Kurang. Dokter aktif = customer berbeda yang dikunjungi.
3. File: `Services/PerformanceScore` (baru), `components/kinerja.blade.php` (baru), 3 `DashboardController`, 3 view dashboard, `SettingController`, `admin/settings/index`.
4. Tanpa SQL. Perlu `npm run build` (kelas Tailwind) + `php artisan view:clear`. BELUM dites jalan.

## KUIS (2026-12-28)
1. Admin menu Kuis (`/admin/kuis`): judul + soal teks (baris kosong antar soal, * = jawaban benar), kirim ke semua sales / semua atasan / pilih orang; lihat nilai; hapus. Tanpa edit. Soal pilihan ganda (A/B/C/D otomatis) atau isian (`=jawaban|alternatif`, dinilai otomatis: cocok persis, abaikan huruf besar/kecil + spasi ganda).
2. Sales + atasan menu Kuis (`/kuis`): kerjakan sekali.
3. Penilaian kinerja: komponen ke-4 = rata-rata nilai kuis yang dikirim bulan itu (belum dikerjakan = 0; tidak ada kuis = tidak dihitung). Atasan kini ikut dinilai (dashboard admin semua atasan, dashboard atasan dirinya sendiri).
4. ASUMSI (belum dikonfirmasi): "admin atau atasan" = penerima karyawan atau atasan; pembuat kuis hanya admin; bobot sama. User baru tidak otomatis dapat kuis lama.
5. DEPLOY: jalankan `supabase/19_kuis.sql` DULU, lalu `npm run build`, deploy, `php artisan route:clear` + `view:clear`. BELUM dites (sandbox tanpa PHP).

## KUIS v2 (2026-12-28) — menggantikan bagian KUIS yang berbeda
1. Admin: tab Bikin Kuis (form ala Google Formulir: tambah/hapus soal, pilihan A-D atau isian) + Riwayat Kuis (daftar, klik = detail nilai + jawaban per orang). Input teks `*`/`=` sudah diganti.
2. Sales/atasan: tab Kuis Aktif + Riwayat; tiap kuis halaman sendiri.
3. Periode `starts_on`..`ends_on` (inklusif); di luar periode tidak bisa dikirim. Sebelum `starts_on` kuis TIDAK muncul di sales/atasan (admin boleh buat H-3).
4. Kinerja: nilai kuis masuk bulan `ends_on`; belum dikerjakan = 0 hanya setelah ditutup.
5. Submenu dibuat sebagai TAB di halaman, bukan dropdown sidebar (sidebar cuma ikon + tab bar HP). Belum dikonfirmasi user.
6. DEPLOY: `19_kuis.sql` lalu `20_kuis_periode.sql`, `npm run build`, `route:clear` + `view:clear`. BELUM dites.

## NAMA PERAN (2026-12-28)
1. Tampilan: Karyawan -> Sales, Atasan -> Koordinator (termasuk kolom "Atasan" di form user, filter, judul, pesan, export/PDF). `Role::label()`.
2. Database, `role:` middleware, route, nama variabel/folder TETAP `karyawan`/`atasan`. Tanpa SQL.
3. Mulai sekarang di catatan lama "atasan" = koordinator di layar. BELUM dites.

## PETA OPENFREEMAP (2026-12-28)
1. Peta dasar di layar ganti dari tile OSM ke OpenFreeMap (style liberty, tanpa key). Leaflet TETAP (pin, garis rute, klik peta tidak berubah), ditambah `maplibre-gl` + `@maplibre/maplibre-gl-leaflet`.
2. File: `resources/js/route-map.js`, `resources/css/app.css` (filter dark), `package.json` + lock. Env: `VITE_MAP_STYLE_URL` (pengganti `VITE_MAP_TILE_URL`).
3. Peta di PDF tetap tile OSM (`PDF_MAP_TILE_URL`): OpenFreeMap vector saja di server. Pencarian alamat tetap Nominatim, rute OSRM.
4. Perlu `npm install` + `npm run build`. Butuh WebGL di HP.

## TOMBOL 2D/3D PETA (2026-12-28)
1. Tombol kanan atas tiap peta. 3D = peta MapLibre miring di atas Leaflet (gedung muncul saat di-zoom dekat), pin/garis disalin, klik pilih lokasi tetap jalan. Geser pin (drag) hanya di 2D.
2. File: `resources/js/map-3d.js` (baru), `route-map.js`, `app.css`. Build sukses, BELUM dites di browser.

## PETA PENUH KUNJUNGAN (2026-12-29)
1. Menu Kunjungan admin + koordinator: tab Daftar Kunjungan | Peta Penuh (`/admin/visits/map`, `/atasan/visits/map`).
2. Titik = lokasi check-in, warna per sales, label 2 huruf nama. Filter sales + rentang tanggal (default hari ini). Garis antar titik hanya bila 1 hari. Maks 2000 titik.
3. File: `VisitMapController`, `views/visits/map`, `components/visit-tabs`, `visits/manage`, `route-map.js`, `routes/web.php`. Tanpa SQL. Build sukses, BELUM dites di browser.

## 3D MIRIP OSM (2026-12-29)
1. Mode 3D pakai style OpenFreeMap `bright` + lapisan gedung sendiri (tanpa data tinggi = 6 m); zoom otomatis dekat ke pin pertama. Opsional env `VITE_MAP_3D_STYLE_URL`. BELUM dites di browser.

## 3D DISAMAKAN DEMO OPENFREEMAP (2026-12-29) — menggantikan "3D MIRIP OSM"
1. 3D = style Liberty + pitch (gedung bawaan); lapisan gedung tambahan dan `VITE_MAP_3D_STYLE_URL` dibuang. 3D tetap terang walau dark mode. Zoom otomatis 15. BELUM dites di browser.

## KAMERA 3D (2026-12-29)
1. Masuk 3D: animasi miring ke 50 derajat, utara di atas (perkiraan dari screenshot demo). Putar: klik kanan + geser / dua jari. BELUM dites di browser.

## TOMBOL KAMERA 3D (2026-12-29)
1. Tombol putar kiri/kanan + miring/tegak di kanan bawah mode 3D. BELUM dites di browser.

## FIX 3D TIDAK MUNCUL (2026-12-29)
1. Kotak 3D setinggi 0 karena CSS MapLibre menimpa position. Diperbaiki di app.css. BELUM dites di browser.

## FIX LANGIT 3D (2026-12-29)
1. Area di atas cakrawala transparan (peta 2D tembus). Diberi latar langit; miring maksimum 65 derajat. BELUM dites di browser.

## ATURAN UI/UX (2026-12-29)
1. `resources/css/ux.css` (baru) + `resources/js/ux.js` (baru): hierarki judul, type scale 1.25, spacing 8pt, warna semantik (success/warning/danger/info), target sentuh 44px + tombol kirim kuis menempel bawah di HP, efek tekan/fokus/spinner kirim.
2. Warna skor kinerja mengikuti semantik; pesan sukses/gagal di halaman kuis.
3. Cakupan: aturan global; halaman lama belum dirombak satu per satu. BELUM dites di browser.

## ROMBAK UI SEMUA HALAMAN (2026-12-29)
1. Kartu lama -> glass-panel, input lama -> glass-input, tombol biru -> primary pill, tombol abu -> sekunder; tombol simpan di halaman create/edit menempel bawah di HP.
2. `tailwind.config.js`: emerald/rose/yellow/orange/indigo/sky dipetakan ke 4 warna semantik.
3. Tidak disentuh: PDF, slip, email, halaman auth. Struktur/urutan isi halaman tidak diubah. BELUM dites di browser.

## FIX CHECKBOX MELEBAR (2026-12-29)
1. Akibat rombak UI, checkbox dapat class glass-input (melebar, menimpa label). Semua checkbox/radio dikembalikan.
