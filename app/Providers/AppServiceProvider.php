<?php

namespace App\Providers;

use App\Support\SupabaseStorageAdapter;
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
        //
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
