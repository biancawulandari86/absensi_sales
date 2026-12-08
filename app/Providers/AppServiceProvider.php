<?php

namespace App\Providers;

use App\Support\PgsqlConnection;
use App\Support\SupabaseStorageAdapter;
use Illuminate\Database\Connection;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use League\Flysystem\Filesystem;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Helper my_route_name() / my_route_prefix() (rute sales + atasan "saya")
        require_once app_path('Support/helpers.php');

        // Fix boolean = integer di Postgres saat ATTR_EMULATE_PREPARES aktif (lihat PgsqlConnection)
        Connection::resolverFor('pgsql', function ($connection, $database, $prefix, $config) {
            return new PgsqlConnection($connection, $database, $prefix, $config);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Disk 'supabase': REST API Supabase Storage, tanpa paket S3.
        Storage::extend('supabase', function ($app, array $config) {
            $adapter = new SupabaseStorageAdapter(
                (string) ($config['project_ref'] ?? ''),
                (string) ($config['bucket'] ?? 'absensi'),
                (string) ($config['service_key'] ?? ''),
                $config['url'] ?? null,
            );

            return new FilesystemAdapter(new Filesystem($adapter, $config), $adapter, $config);
        });
    }
}
