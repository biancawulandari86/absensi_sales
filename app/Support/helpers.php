<?php

if (!function_exists('my_route_name')) {
    /**
     * Nama rute "milik sendiri" (absensi, kunjungan, klaim BBM) sesuai grup rute yang sedang aktif.
     * Dipakai bersama oleh sales (sales.*) dan koordinator (atasan.saya.*), jadi controller + view tidak perlu digandakan.
     */
    function my_route_name(string $suffix): string
    {
        $current = (string) optional(request()->route())->getName();

        return (str_starts_with($current, 'atasan.saya.') ? 'atasan.saya.' : 'karyawan.') . $suffix;
    }
}

if (!function_exists('my_route_prefix')) {
    /** Awalan rute milik sendiri: 'karyawan' atau 'atasan.saya'. */
    function my_route_prefix(): string
    {
        return rtrim(my_route_name(''), '.');
    }
}
