# design.md — Liquid Glass design system (Absensi Karyawan)

**Aturan emas:** semua tampilan baru atau perubahan UI WAJIB ikut file ini. Ubah token/komponen di sini dulu, baru di kode. Sumber asli: zip `stitch_website_ui_kit_design` (`DESIGN.md`, `admin_dashboard_liquid_glass_ui_kit/code.html`, `liquid_glass_ui_kit/code.html`). Kalau konflik, urutan prioritas: file ini > `admin_dashboard...code.html` > `DESIGN.md` zip.

## 0. Keputusan implementasi (menang atas token mentah di bawah)

| Hal | Keputusan |
|---|---|
| Font | **Outfit** 300/400/500/600/700 untuk semua teks (dashboard referensi hanya pakai Outfit; Inter di token zip tidak dipakai). Dimuat dari `fonts.bunny.net` |
| Tema | **Dark default**, light tersedia. Toggle di header, simpan di `localStorage` key `darkMode` (`'false'` = light, selain itu dark). Tailwind `darkMode: 'class'` |
| Aksen | `#4a90e2` (Tailwind `primary`). Gradient tombol/avatar: `#4a90e2 → #6366f1` |
| Canvas dark | `linear-gradient(135deg,#0b1120,#0f172a 45%,#131c31)` + 2 orb ambient |
| Canvas light | `linear-gradient(135deg,#e0eaf5,#cfdceb 45%,#dfe8f3)` |
| Navigasi | Sidebar glass ikon-saja dengan **notch melengkung**; item aktif menampilkan label. Mobile (<md): tab bar glass di bawah (ikon + label, geser samping, menu aktif otomatis di tengah). Tabel di HP otomatis jadi kartu (`mobile-tables.js`, `.m-cards`): tabel wajib punya `<thead>` |
| Header | 3 kolom: kiri nama app + role, tengah judul halaman (`$header`), kanan pill (toggle tema + avatar → menu Profile/Logout) |
| Kartu | `glass-panel liquid-card rounded-3xl` (KPI p-5, panel p-6) |
| Aksi cepat | `glass-panel liquid-card liquid-pill-btn` (pill penuh) |

## 1. Token kode (CSS ada di `resources/css/app.css`)

| Class | Fungsi |
|---|---|
| `body.glass-app` | Canvas + font. Wajib di `<body>` semua layout |
| `.ambient-orb-1/2` | Orb latar (2 div `aria-hidden` setelah `<body>`) |
| `.glass-panel` | Permukaan glass (blur 28px, rim 1px, shadow lembut) |
| `.liquid-card` | Rim iridescent (`::before`). Jangan dipakai pada elemen yang butuh dropdown keluar (overflow hidden) |
| `.glass-card-hover` | Angkat -3px + glow saat hover (khusus kartu yang bisa diklik/ditekankan) |
| `.liquid-pill-btn` | Bentuk pill penuh |
| `.liquid-avatar` | Avatar gradient biru-indigo |
| `.btn-primary` | Tombol utama (pill, gradient aksen). Komponen `<x-primary-button>` |
| `.btn-glass` | Tombol sekunder, dipasangkan `glass-panel`. Komponen `<x-secondary-button>` |
| `.glass-input` | Input glass. Komponen `<x-text-input>` |
| `.glass-sidebar*`, `.mobile-tabbar` | Sidebar desktop (notch) dan tab bar bawah mobile |
| `.glass-swal` | Popup SweetAlert |

Warna ikon KPI (gradient `from-X-400/25 to-Y/20` + border `X-400/35`): biru=karyawan/umum, emerald=hadir/sukses, amber=pending/telat, indigo/violet=uang & laporan.

Status badge: `rounded-full px-2 py-0.5 text-xs` + `bg-{warna}-400/20 text-{warna}-700 dark:text-{warna}-300 border border-{warna}-400/30` (emerald=on time, amber=late).

## 2. Cara bikin halaman baru

1. Pakai `<x-app-layout>` dengan `<x-slot name="header">Judul</x-slot>`. Layout sudah memasang sidebar sesuai role.
2. Susun konten dengan `glass-panel liquid-card rounded-3xl p-6`. Teks: judul `text-base font-medium text-slate-800 dark:text-white`, label `text-xs text-slate-500 dark:text-slate-400`, angka besar `text-3xl font-semibold`.
3. Form: `<x-input-label>`, `<x-text-input>`, `<x-primary-button>`. Tombol bahaya `<x-danger-button>`.
4. Menu sidebar baru: tambah `<x-nav-link>` di `resources/views/layouts/sidebar/{role}.blade.php`. Format WAJIB: `<svg>` + `<span class="nav-label">X</span><span class="nav-tooltip">X</span>`. Satu item aktif saja (`:active=`).
5. Halaman lama (Breeze: `bg-white dark:bg-gray-800 rounded-lg shadow`) masih jalan lewat **COMPAT LAYER** di bawah `app.css`. Halaman baru JANGAN bergantung layer itu; konversi halaman lama ke class `glass-*` bertahap, lalu hapus aturan compat yang tidak terpakai.
6. Jangan tambah font, warna aksen, atau radius baru tanpa ubah file ini.

7. Filter daftar request (Leave/Overtime): pakai `<x-request-filter :employees="$employees" [:show-type="true"] />`, controller baca `status`, `user_id`, `type`, `from`, `to`. Jangan bikin tab/link filter sendiri.
   - Pengecualian: halaman Cuti admin/atasan memakai form filter glass sendiri (filter jenis cuti dari tabel `leave_types`, bukan `Leave::IZIN_TYPES`). Tab antar-halaman (Cuti: Pengajuan/Saldo, Settings: Umum/Jenis Cuti) pakai komponen `cuti-tabs` / `settings-tabs`.

8. Aksi di tabel: pakai chip `act-btn` + `act-view` (biru), `act-edit` (kuning), `act-delete` (merah) dengan ikon. Hapus selalu lewat `confirmDelete(formId, title, text)` (SweetAlert glass), bukan `confirm()`. Form tambah data singkat (mis. Add New User) = popup `<x-modal>` di halaman index, bukan halaman terpisah; error validasi membuka popup lagi lewat hidden `_form` + `old('_form')`.

## 3. Dropdown, select, date/time picker

| Elemen | Aturan |
|---|---|
| `<select>` (single) | Otomatis jadi dropdown glass oleh `resources/js/glass-select.js`: tombol `.glass-input.gs-btn` + panel `.gs-panel.glass-panel` (sudut 1.25rem, opsi `.gs-opt` hover/aktif aksen `#4a90e2`). `<select>` asli tetap ada tersembunyi, jadi `name`, `required`, `old()`, `x-model`, event `change` jalan normal. Tidak perlu ubah view |
| Keyboard | Panah buka/pindah, Enter/Spasi pilih, Esc tutup, ketik huruf lompat ke opsi. Panel buka ke atas bila ruang bawah kurang |
| Pengecualian | `<select multiple>`, atribut `data-native`, atau di dalam `[data-native-selects]` tetap native |
| Dropdown custom lain (menu user, dll) | `glass-panel rounded-2xl`, item `hover:bg-primary/10`, tutup lewat klik luar (`@click.away`) |
| Date/time/month input | Otomatis jadi picker glass oleh `resources/js/glass-picker.js` (kalender Senin-Minggu, pilih bulan, kolom jam:menit). Input asli tetap ada tersembunyi (nilai `YYYY-MM-DD`, `HH:MM`, `YYYY-MM`, sama dengan native) jadi `name`, `required`, `old()`, `x-model`, event jalan normal. Panel `position: fixed` (tidak terpotong `overflow-hidden`). Pengecualian: atribut `data-native` atau di dalam `[data-native-selects]`. Tulis `<input type="date">` biasa, jangan bikin picker sendiri. Belum ada dukungan `min`/`max`/`step`. Tahun saja (tanpa bulan/tanggal): tulis `<input type="text" data-year name="year" value="2026">`, jadi picker glass kisi 12 tahun (panah geser 12 tahun, tombol "Tahun ini"), nilai `YYYY`. Dipakai di Cuti (Saldo tahun) |
| Input angka | Tanpa panah naik/turun (CSS global), scroll mouse tidak mengubah nilai |
| Brand/nama app/role | Tidak ditampilkan di header/drawer (kiri atas kosong). Role tidak ditampilkan di layout (dropdown avatar hanya nama + email). Judul tab dari `APP_NAME` (default `Absensi`) |
| Menambah select baru | Tulis `<select>` biasa dengan class lebar (`w-full`, `mt-1`, dst; class layout disalin ke pembungkus). Jangan bikin dropdown buatan sendiri |
| Pencarian di dropdown | Otomatis: panel punya kolom cari `.gs-search` (sticky, pil glass) bila opsi >= 8 (provinsi, kab/kota, kecamatan, daftar customer panjang). Cocok di bagian mana pun teks, tanpa peduli huruf besar/kecil; panah + Enter + Esc jalan; fokus otomatis hanya di perangkat mouse (di HP keyboard menutupi daftar). Paksa dengan `data-search`, matikan dengan `data-no-search` |

- Popup apa pun di dalam `glass-panel` (dropdown, picker, menu besar) WAJIB di-portal ke `<body>` dan `position: fixed`. Kartu glass membuat stacking context + containing block (backdrop-filter/transform), jadi `absolute`/`z-index` di dalamnya ketimpa kartu lain dan posisi `fixed` meleset.

## 4. Larangan

- Tidak ada drop shadow tebal; kedalaman = blur + rim + shadow difus.
- Tidak ada warna solid putih/abu opak untuk kartu. Selalu translusen.
- Jangan pakai `localStorage` key lain untuk tema.
- Tidak pakai CAPS-semua untuk label (kecuali sudah ada di tombol bawaan lama).
- Motion hanya: blob sidebar (12s, mati bila `prefers-reduced-motion`), hover angkat kartu, transisi tema 0.35s.

## 5. Peta Leaflet + kamera capture (absensi sales)

| Elemen | Aturan |
|---|---|
| Peta | Selalu lewat `<x-route-map :route|:points>` (peta rute) atau elemen `data-map="pick|ab"` (lihat header `resources/js/route-map.js`). Jangan init Leaflet manual di view. Kontainer `.glass-map` (`gm-sm` 15rem, default 22rem, `gm-lg` 28rem), sudut 1.5rem, rim glass, `isolation: isolate` supaya z-index Leaflet tidak menimpa dropdown/picker (z 1000) |
| Tile | OSM standar (`tile.openstreetmap.org`); dark = filter CSS `.gm-tiles` di `html.dark`. Override `VITE_MAP_TILE_URL`. Atribusi OSM wajib tampil |
| Pin | Huruf A, B, C (urut waktu). Warna: hijau `gm-start` = mulai/posisi sales, biru-indigo `gm-visit` = customer/kunjungan, oranye-merah `gm-off` = off-location, ungu `gm-end` = selesai |
| Rute | Garis lurus putus-putus dulu, lalu diganti rute jalan OSRM publik (demo, fair use). Gagal = tetap garis lurus. Teks jarak ditulis ke elemen `distance-id` |
| Kamera | Selalu `<x-capture-form>` (GPS + kamera live + cap). Tidak boleh ada `<input type=file>` untuk foto absen/kunjungan |
| Cap foto | Server mencap jam server + koordinat + nama (`PhotoStampService`); browser hanya cadangan bila GD tidak ada |
| Badge | `badge` + warna status (`bg-{warna}-400/20 text-{warna}-700 dark:text-{warna}-300 border-{warna}-400/30`): sky = berjalan, emerald = selesai, amber = off-location/telat |

## 6. Halaman Login (2026-12-07)

Sumber: zip `stitch_website_ui_kit_design__1_` (`code.html`, `screen.png`). Login = halaman mandiri `resources/views/auth/login.blade.php` (tidak pakai `<x-guest-layout>`); halaman auth lain (register, forgot, reset, confirm) tetap pakai guest-layout glass biasa.

| Hal | Aturan |
|---|---|
| Tema | Selalu dark, tidak ikut toggle `darkMode`. `<html class="dark">` dikunci, `<body class="login-app">` |
| Font | Outfit (bukan Inter dari zip, sesuai bagian 0) |
| Canvas | 2 radial gradient biru-indigo kiri/kanan atas + linear ke `#02020a` (CSS `body.login-app`) |
| Kartu | `.login-card` (glass, blur 28px, rim putih) + `.login-card-glow` (cahaya atas), `rounded-3xl`, lebar maks 440px |
| Judul | `.login-heading` (gradient putih-abu) |
| Label / input | `.login-label` (kecil, uppercase, sesuai zip: pengecualian larangan CAPS bagian 4), `.login-input` |
| Tombol | `.login-btn` pill putih, teks gelap |
| Password | Tombol mata (Alpine `show`) ganti `type` password/text |
| Field Laravel | Tetap `email`, `password`, `remember`; error lewat `<x-input-error>`, status lewat `<x-auth-session-status>` |

---

# Lampiran A — Spesifikasi asli dari zip (`DESIGN.md`)

Token YAML mentah (palet Material-style untuk referensi; kode memakai Tailwind slate + `#4a90e2`, bukan semua token ini):

```yaml
name: Minimal Glassmorphism
colors:
  surface: '#f8f9ff'
  surface-dim: '#d5dae4'
  surface-bright: '#f8f9ff'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#eef4fe'
  surface-container: '#e9eef8'
  surface-container-high: '#e3e8f3'
  surface-container-highest: '#dde3ed'
  on-surface: '#161c23'
  on-surface-variant: '#414751'
  inverse-surface: '#2b3139'
  inverse-on-surface: '#ecf1fb'
  outline: '#717783'
  outline-variant: '#c1c7d3'
  surface-tint: '#0060ac'
  primary: '#005da7'
  on-primary: '#ffffff'
  primary-container: '#2976c7'
  on-primary-container: '#fdfcff'
  inverse-primary: '#a4c9ff'
  secondary: '#4c6172'
  on-secondary: '#ffffff'
  secondary-container: '#cde2f7'
  on-secondary-container: '#516577'
  tertiary: '#7f5300'
  on-tertiary: '#ffffff'
  tertiary-container: '#a06900'
  on-tertiary-container: '#fffbff'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#d4e3ff'
  primary-fixed-dim: '#a4c9ff'
  on-primary-fixed: '#001c39'
  on-primary-fixed-variant: '#004883'
  secondary-fixed: '#d0e5fa'
  secondary-fixed-dim: '#b4c9dd'
  on-secondary-fixed: '#071d2d'
  on-secondary-fixed-variant: '#35495a'
  tertiary-fixed: '#ffddb4'
  tertiary-fixed-dim: '#ffb953'
  on-tertiary-fixed: '#291800'
  on-tertiary-fixed-variant: '#633f00'
  background: '#f8f9ff'
  on-background: '#161c23'
  surface-variant: '#dde3ed'
typography:
  display-lg:
    fontFamily: Outfit
    fontSize: 48px
    fontWeight: '300'
    lineHeight: 56px
    letterSpacing: -0.02em
  display-lg-mobile:
    fontFamily: Outfit
    fontSize: 36px
    fontWeight: '300'
    lineHeight: 44px
    letterSpacing: -0.02em
  headline-lg:
    fontFamily: Outfit
    fontSize: 32px
    fontWeight: '300'
    lineHeight: 40px
    letterSpacing: -0.01em
  headline-md:
    fontFamily: Outfit
    fontSize: 24px
    fontWeight: '400'
    lineHeight: 32px
  headline-sm:
    fontFamily: Outfit
    fontSize: 18px
    fontWeight: '500'
    lineHeight: 26px
  body-lg:
    fontFamily: Inter
    fontSize: 16px
    fontWeight: '400'
    lineHeight: 24px
  body-md:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '400'
    lineHeight: 20px
  body-sm:
    fontFamily: Inter
    fontSize: 13px
    fontWeight: '400'
    lineHeight: 18px
  label-lg:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '500'
    lineHeight: 20px
    letterSpacing: 0.01em
  label-md:
    fontFamily: Inter
    fontSize: 12px
    fontWeight: '500'
    lineHeight: 16px
    letterSpacing: 0.02em
  label-sm:
    fontFamily: Inter
    fontSize: 11px
    fontWeight: '500'
    lineHeight: 14px
    letterSpacing: 0.04em
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  gutter: 1rem
  margin: 1.5rem
  space-xs: 0.25rem
  space-sm: 0.5rem
  space-md: 1rem
  space-lg: 1.5rem
  space-xl: 2rem
```


## Brand & Style

This design system embodies a **Clean, Calm, and Clear** aesthetic, built for modern web applications, personal dashboards, and productivity UI kits. It targets users who value visual tranquility, uncluttered information hierarchy, and tactile digital surfaces.

The visual language fuses **Minimalism** with **Glassmorphism**:
- **Minimalism** governs the content density, generous whitespace, restrained color palette, and light-weight geometric typography.
- **Glassmorphism** provides depth and materiality through frosted, translucent card surfaces, soft backdrop blurs, and delicate 1px rim-light borders that separate foreground widgets from atmospheric, organic backgrounds.
- **Dual-Mode Parity** is a core pillar: Light Mode evokes crisp morning mist and frosted ice, while Dark Mode evokes midnight obsidian and smoked glass.

## Colors

The palette is intentionally restrained, relying on cool slate neutrals, pure white highlights, and a single calm azure accent (`#4A90E2`) used sparingly for active states, progress rings, and interactive focus.

### Light Mode Tokens
- **Canvas Background**: Soft misty slate gradient (`#DCE5EE` to `#EEF3F8`).
- **Glass Surface**: `rgba(255, 255, 255, 0.38)` with `backdrop-filter: blur(20px)`.
- **Glass Border (Rim)**: `1px solid rgba(255, 255, 255, 0.65)`.
- **Primary Text (on Glass)**: `#FFFFFF` for high-emphasis widget data (e.g., temperatures, dates), `#F8FAFC` for body copy, and `rgba(255, 255, 255, 0.78)` for secondary labels.
- **Primary Text (on Canvas)**: `#111827` for top-level page headers.

### Dark Mode Tokens
- **Canvas Background**: Deep midnight obsidian gradient (`#0E141B` to `#17212B`).
- **Glass Surface**: `rgba(255, 255, 255, 0.06)` with `backdrop-filter: blur(20px)`.
- **Glass Border (Rim)**: `1px solid rgba(255, 255, 255, 0.12)`.
- **Primary Text (on Glass & Canvas)**: `#F8FAFC` for headings and primary data, `#CBD5E1` for body copy, and `#94A3B8` for muted labels.
- **Accent**: `#4A90E2` for progress indicators, active toggles, and focus rings.

## Typography

Typography pairs **Outfit** for display and widget headlines with **Inter** for UI copy, lists, and micro-labels.

- **Light-Weight Display**: Large numerical readouts (such as temperatures, dates, and percentages) use `300` (Light) weight in **Outfit** to maintain an airy, effortless presence.
- **Crisp Legibility**: **Inter** at `400` and `500` weights ensures high legibility against translucent frosted backgrounds.
- **Responsive Scaling**: Display sizes above `32px` scale down on mobile viewports (`display-lg-mobile`) to prevent wrapping inside compact glass widgets.

## Layout & Spacing

The design system uses a **12-column fluid grid** on desktop and tablet, collapsing to a **4-column fluid grid** on mobile.

- **Grid & Gutters**: A consistent `1rem` (`16px`) gutter separates widget cards and icon tiles, creating a balanced bento-box rhythm.
- **Card Padding**: Standard glass cards use `space-lg` (`1.5rem` / `24px`) internal padding, while compact utility tiles (such as icon containers) use `space-md` (`1rem` / `16px`).
- **Breakpoints**:
  - **Mobile (`< 640px`)**: 4-column grid, `1rem` outer margins, single-column stacked widgets with 4-column icon rows.
  - **Tablet (`640px – 1024px`)**: 8-column grid, `1.5rem` outer margins, 2-column widget pairing.
  - **Desktop (`> 1024px`)**: 12-column grid capped at `1200px` max-width, `2rem` outer margins, multi-column bento layouts.

## Elevation & Depth

Depth is achieved exclusively through **Glassmorphism**—layering translucent surfaces over soft, organic ambient backgrounds rather than relying on heavy drop shadows or opaque tonal steps.

- **Backdrop Blur**: All primary cards and floating controls apply `backdrop-filter: blur(20px)` paired with `saturate(140%)` to softly diffuse underlying shapes.
- **Rim Lighting**: A `1px` inner-edge border (`rgba(255, 255, 255, 0.65)` in Light Mode; `rgba(255, 255, 255, 0.12)` in Dark Mode) defines card boundaries crisply without visual heaviness.
- **Ambient Shadows**: Shadows are ultra-diffused and low-opacity (`0 8px 32px rgba(14, 20, 27, 0.08)` in Light Mode; `0 12px 36px rgba(0, 0, 0, 0.35)` in Dark Mode) to anchor floating glass layers.

## Shapes

The shape language is **Rounded** (`roundedness: 2`), softening every container to reinforce the calm, organic mood.

- **Cards & Bento Widgets**: `rounded-xl` (`1.5rem` / `24px`) for primary containers such as weather, media player, and quote cards.
- **Icon Containers & Controls**: `rounded-lg` (`1rem` / `16px`) for square app icon tiles, search inputs, and media thumbnails.
- **Chips, Badges & Circular Buttons**: Full pill (`9999px`) for circular action buttons (e.g., `+` add task, play/pause) and status pills.

## Components

### Frosted Glass Cards
- **Surface**: Translucent glass fill with `20px` backdrop blur, `1px` rim border, and `1.5rem` (`24px`) border-radius.
- **Internal Structure**: Use `1.5rem` padding and subtle `1px` vertical or horizontal dividers (`rgba(255, 255, 255, 0.2)` in Light Mode, `rgba(255, 255, 255, 0.08)` in Dark Mode) to separate multi-part data (e.g., weather + date).

### Buttons
- **Primary / Glass Action**: Translucent fill matching card surfaces with a slightly brighter hover state (`+10%` white opacity) and smooth `150ms` ease-out transitions.
- **Icon-Only Circular Buttons**: `32px × 32px` or `40px × 40px` circular glass buttons with centered `1.5px` stroke icons.

### Icon Containers
- **App / Utility Tiles**: Square `1:1` aspect ratio containers with `1rem` (`16px`) border-radius, centered `24px` outline icons (`1.5px` stroke weight), and uniform `1rem` grid gaps.

### Search Inputs
- **Styling**: Full-width or flex-1 frosted bar with `1rem` (`16px`) border-radius, `48px` height, leading magnifying glass icon, and `14px` placeholder text at `60%` opacity. Focus state illuminates the `1px` rim border with `#4A90E2` (or pure white in Light Mode).

### Lists & Progress Indicators
- **Task Lists**: Clean bulleted or checkable rows with `0.5rem` (`8px`) vertical spacing and `14px` Inter text.
- **Circular Progress**: `6px` stroke-width SVG rings with rounded linecaps; track uses `rgba(255, 255, 255, 0.15)` and active progress uses `#FFFFFF` (Light Mode) or `#4A90E2` (Dark Mode).

### Chips, Checkboxes & Radio Buttons
- **Chips**: Pill-shaped (`9999px`) frosted tags with `0.25rem 0.75rem` padding and `12px` medium labels.
- **Checkboxes & Radios**: `18px × 18px` translucent containers with `1px` rim borders; checked states fill with `#4A90E2` and crisp white indicators.

- Pin peta semua sales (Visits admin/atasan, filter tanggal tanpa pilih sales): warna pin = sales (`RouteBuilder::PALETTE`, urutan di daftar sales = warna stabil), angka = urutan kunjungan sales itu, cincin merah (`.gm-ring`) = di luar radius, garis putus-putus per sales, legend chip nama sales di bawah peta. Titik kirim `color` + `user_id` ke `<x-route-map>`; peta satu sales tetap warna status (hijau/biru/merah/ungu).
- Halaman BBM (sales/atasan `karyawan/bbm/*`, admin `admin/bbm/*`) tidak punya pola baru: kartu `glass-panel liquid-card rounded-3xl` (p-5 KPI, p-6 panel), input `glass-input`, tombol `btn-primary` / `btn-glass glass-panel`, tab lewat komponen `bbm-tabs`. Flag audit lewat komponen `fuel-flags`: merah `red-400/20` + teks `red-700` (dark `red-300`), kuning `amber-400/20`, info `slate-400/20`, bentuk `rounded-2xl border px-3 py-2 text-xs`. Tombol unduh Excel/PDF audit = `btn-glass glass-panel`. Kartu KPI "Klaim BBM menunggu" di dasbor admin = kartu tautan seperti "Menunggu persetujuan" (grid ringkasan `xl:grid-cols-5`). Panel "Saya hari ini" di dasbor atasan = panel status yang sama dengan dasbor sales.
- Layout utama: konten bergeser `md:pl-[172px]` (sebelumnya 128px) supaya label item aktif sidebar (menjorok keluar, sampai ±190px untuk nama panjang seperti "Kunjungan Saya") tidak menimpa/mepet isi halaman di iPad. Layar pendek (`min-width 768px` + `max-height 700px`): padding vertikal sidebar 28px dan jarak antar item dirapatkan supaya menu panjang muat.
