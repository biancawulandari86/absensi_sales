<?php

namespace App\Support;

use Illuminate\Database\PostgresConnection;

/**
 * Koneksi Postgres yang aman untuk Supabase Transaction Pooler.
 *
 * Masalah: PDO::ATTR_EMULATE_PREPARES = true (wajib untuk pooler :6543) membuat
 * binding diinline sebagai literal. Laravel mengubah bool jadi int (true -> 1),
 * jadi query jadi `where "is_active" = 1` -> error Postgres
 * "operator does not exist: boolean = integer".
 *
 * Fix: bool dikirim sebagai string 'true'/'false' (literal ber-kutip, Postgres
 * otomatis cast ke boolean untuk SELECT/INSERT/UPDATE).
 */
class PgsqlConnection extends PostgresConnection
{
    public function prepareBindings(array $bindings)
    {
        foreach ($bindings as $key => $value) {
            if (is_bool($value)) {
                $bindings[$key] = $value ? 'true' : 'false';
            }
        }

        return parent::prepareBindings($bindings);
    }
}
