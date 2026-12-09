# Data wilayah (permanen di project)

Dropdown alamat customer (provinsi > kabupaten/kota > kecamatan) membaca file JSON di folder ini lewat `App\Support\Wilayah`. Tidak ada tabel database.

- `root.json`: 38 provinsi.
- `{kode_provinsi}.json` (mis. `35.json`): kabupaten/kota di provinsi itu (514 total).
- `{kode_kab_kota}.json` (mis. `35.73.json`): kecamatan di kab/kota itu (7.285 total).
- Desa/kelurahan tidak dimasukkan.
- Sumber: github.com/cahyadsn/wilayah, `db/wilayah.sql` (Kepmendagri 2025; header file menyebut 300.2.2-2138, terakhir diedit 2026-02-13).
- Perbarui: ambil `wilayah.sql` terbaru, jalankan `python3 build.py /path/ke/wilayah.sql` di folder ini, commit hasilnya.
- Alamat customer menyimpan kode + nama wilayah di kolom `customers`, jadi data lama tetap terbaca walau nama wilayah berubah di data baru.
