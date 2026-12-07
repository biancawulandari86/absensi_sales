<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use League\Flysystem\Config;
use League\Flysystem\DirectoryAttributes;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\UnableToCopyFile;
use League\Flysystem\UnableToCreateDirectory;
use League\Flysystem\UnableToDeleteFile;
use League\Flysystem\UnableToMoveFile;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToRetrieveMetadata;
use League\Flysystem\UnableToSetVisibility;
use League\Flysystem\UnableToWriteFile;

/**
 * Adapter Flysystem minimal untuk Supabase Storage lewat REST API.
 * Tanpa paket league/flysystem-aws-s3-v3. Hanya pakai HTTP client bawaan Laravel.
 * Dipakai: put, delete, exists, get, url. Operasi lain tidak didukung.
 */
class SupabaseStorageAdapter implements FilesystemAdapter
{
    public function __construct(
        private string $projectRef,
        private string $bucket,
        private string $serviceKey,
        private ?string $publicUrl = null,
    ) {
    }

    private function base(): string
    {
        return 'https://' . $this->projectRef . '.supabase.co/storage/v1';
    }

    private function http()
    {
        $req = Http::withHeaders(['apikey' => $this->serviceKey])->timeout(25);

        // Key legacy (JWT, awalan eyJ) juga perlu Authorization Bearer.
        if (str_starts_with($this->serviceKey, 'eyJ')) {
            $req = $req->withToken($this->serviceKey);
        }

        return $req;
    }

    private function objectUrl(string $path): string
    {
        $encoded = implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));

        return $this->base() . '/object/' . $this->bucket . '/' . $encoded;
    }

    public function getUrl(string $path): string
    {
        $root = $this->publicUrl ?: $this->base() . '/object/public/' . $this->bucket;
        $encoded = implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));

        return rtrim($root, '/') . '/' . $encoded;
    }

    public function fileExists(string $path): bool
    {
        return $this->http()->head($this->objectUrl($path))->successful();
    }

    public function directoryExists(string $path): bool
    {
        return false;
    }

    public function write(string $path, string $contents, Config $config): void
    {
        $mime = $config->get('mimetype') ?: $this->guessMime($path, $contents);

        $response = $this->http()
            ->withHeaders(['x-upsert' => 'true', 'Content-Type' => $mime])
            ->withBody($contents, $mime)
            ->post($this->objectUrl($path));

        if (!$response->successful()) {
            throw UnableToWriteFile::atLocation($path, $response->status() . ' ' . $response->body());
        }
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        $this->write($path, (string) stream_get_contents($contents), $config);
    }

    public function read(string $path): string
    {
        $response = $this->http()->get($this->objectUrl($path));

        if (!$response->successful()) {
            throw UnableToReadFile::fromLocation($path, $response->status() . ' ' . $response->body());
        }

        return $response->body();
    }

    public function readStream(string $path)
    {
        $stream = fopen('php://temp', 'w+b');
        fwrite($stream, $this->read($path));
        rewind($stream);

        return $stream;
    }

    public function delete(string $path): void
    {
        $response = $this->http()->delete($this->objectUrl($path));

        // 404 = sudah tidak ada, anggap sukses.
        if (!$response->successful() && $response->status() !== 404) {
            throw UnableToDeleteFile::atLocation($path, $response->status() . ' ' . $response->body());
        }
    }

    public function deleteDirectory(string $path): void
    {
        // Tidak dipakai.
    }

    public function createDirectory(string $path, Config $config): void
    {
        // Supabase Storage tanpa folder nyata. Folder muncul otomatis dari path file.
    }

    public function setVisibility(string $path, string $visibility): void
    {
        throw UnableToSetVisibility::atLocation($path, 'Visibility diatur di bucket Supabase.');
    }

    public function visibility(string $path): FileAttributes
    {
        throw UnableToRetrieveMetadata::visibility($path, 'Visibility diatur di bucket Supabase.');
    }

    public function mimeType(string $path): FileAttributes
    {
        $response = $this->http()->head($this->objectUrl($path));

        if (!$response->successful()) {
            throw UnableToRetrieveMetadata::mimeType($path, (string) $response->status());
        }

        return new FileAttributes($path, null, null, null, $response->header('Content-Type'));
    }

    public function lastModified(string $path): FileAttributes
    {
        throw UnableToRetrieveMetadata::lastModified($path, 'Tidak didukung.');
    }

    public function fileSize(string $path): FileAttributes
    {
        $response = $this->http()->head($this->objectUrl($path));

        if (!$response->successful()) {
            throw UnableToRetrieveMetadata::fileSize($path, (string) $response->status());
        }

        return new FileAttributes($path, (int) $response->header('Content-Length'));
    }

    public function listContents(string $path, bool $deep): iterable
    {
        return [];
    }

    public function move(string $source, string $destination, Config $config): void
    {
        throw UnableToMoveFile::fromLocationTo($source, $destination);
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        throw UnableToCopyFile::fromLocationTo($source, $destination);
    }

    private function guessMime(string $path, string $contents): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $map = [
            'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
            'webp' => 'image/webp', 'gif' => 'image/gif', 'pdf' => 'application/pdf',
        ];

        return $map[$ext] ?? 'application/octet-stream';
    }
}
