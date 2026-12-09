<?php

namespace App\Support;

/**
 * Data wilayah administrasi (provinsi > kab/kota > kecamatan) dari file JSON permanen di
 * database/data/wilayah (sumber: github.com/cahyadsn/wilayah, Kepmendagri 2025). Tanpa database.
 * root.json = provinsi, {kode_prov}.json = kab/kota, {kode_kab}.json = kecamatan.
 */
class Wilayah
{
    /** Daftar [code, name] satu tingkat di bawah $parent (null = provinsi). Kode tidak valid = kosong. */
    public static function children(?string $parent): array
    {
        $key = $parent === null || $parent === '' ? 'root' : $parent;
        if (!preg_match('/^(root|\d{2}|\d{2}\.\d{2})$/', $key)) {
            return [];
        }

        $file = base_path('database/data/wilayah/' . $key . '.json');
        if (!is_file($file)) {
            return [];
        }

        return json_decode(file_get_contents($file), true) ?: [];
    }

    public static function find(?string $code, ?string $parent): ?array
    {
        if (!$code) {
            return null;
        }
        foreach (static::children($parent) as $row) {
            if ($row['code'] === $code) {
                return $row;
            }
        }

        return null;
    }

    /**
     * Validasi kode dari form (provinsi > kab/kota > kecamatan, harus sejalur) dan isi namanya dari data,
     * supaya nama tidak bisa dipalsukan dari browser. Kode tidak valid / tidak sejalur jadi null.
     */
    public static function resolve(array $input): array
    {
        $prov = static::find($input['province_code'] ?? null, null);
        $reg = $prov ? static::find($input['regency_code'] ?? null, $prov['code']) : null;
        $dis = $reg ? static::find($input['district_code'] ?? null, $reg['code']) : null;

        return [
            'province_code' => $prov['code'] ?? null, 'province' => $prov['name'] ?? null,
            'regency_code' => $reg['code'] ?? null, 'regency' => $reg['name'] ?? null,
            'district_code' => $dis['code'] ?? null, 'district' => $dis['name'] ?? null,
        ];
    }
}
