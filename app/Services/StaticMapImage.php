<?php

namespace App\Services;

use App\Support\Geo;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Gambar peta statis untuk PDF (Dompdf tidak bisa jalankan Leaflet).
 * Tempel tile OSM jadi satu kanvas GD, gambar garis rute + pin bernomor, hasil PNG data URI.
 * Gagal (GD mati / tile tidak terjangkau) = return null, PDF tetap jalan tanpa peta.
 */
class StaticMapImage
{
    public const TILE = 256;

    /** Alasan render terakhir gagal (null = sukses). Ditampilkan di PDF supaya penyebab peta kosong kelihatan. */
    public ?string $error = null;

    public function available(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatetruecolor')
            && function_exists('imagecreatefromstring') && function_exists('imagepng');
    }

    /**
     * @param  array  $points  [['lat','lng','label','type'], ...] urut kunjungan (type: start|visit|off|end)
     * @return string|null data URI image/png
     */
    public function render(array $points, int $width = 900, int $height = 340, bool $line = true): ?string
    {
        $this->error = null;
        if (! $this->available()) {
            $this->error = 'ekstensi GD PHP tidak aktif di server';
            Log::warning('StaticMapImage: ' . $this->error);

            return null;
        }

        $points = array_values(array_filter($points, fn ($p) => isset($p['lat'], $p['lng'])
            && Geo::validCoordinates((float) $p['lat'], (float) $p['lng'])));
        if (! $points) {
            $this->error = 'tidak ada titik dengan koordinat valid';

            return null;
        }

        try {
            $path = $line && count($points) > 1 ? ($this->roadPath($points) ?? $this->straightPath($points)) : [];

            $all = array_merge(array_map(fn ($p) => [(float) $p['lat'], (float) $p['lng']], $points), $path);
            $zoom = $this->pickZoom($all, $width, $height);

            // Pusat kanvas = tengah bounding box (dalam piksel dunia pada zoom terpilih)
            $xs = $ys = [];
            foreach ($all as [$lat, $lng]) {
                [$x, $y] = $this->px($lat, $lng, $zoom);
                $xs[] = $x;
                $ys[] = $y;
            }
            $ox = (min($xs) + max($xs)) / 2 - $width / 2;
            $oy = (min($ys) + max($ys)) / 2 - $height / 2;

            $tiles = $this->fetchTiles($zoom, $ox, $oy, $width, $height);
            if (! $tiles) {
                $this->error = $this->error ?: 'tile peta tidak bisa diambil dari server';
                Log::warning('StaticMapImage: ' . $this->error);

                return null;
            }

            $img = imagecreatetruecolor($width, $height);
            imagefill($img, 0, 0, imagecolorallocate($img, 229, 231, 235));
            foreach ($tiles as $t) {
                $tile = @imagecreatefromstring($t['body']);
                if ($tile) {
                    imagecopy($img, $tile, (int) round($t['x'] * self::TILE - $ox), (int) round($t['y'] * self::TILE - $oy), 0, 0, self::TILE, self::TILE);
                    imagedestroy($tile);
                }
            }

            $this->drawPath($img, $path, $zoom, $ox, $oy);
            foreach ($points as $p) {
                [$x, $y] = $this->px((float) $p['lat'], (float) $p['lng'], $zoom);
                $this->drawPin($img, (int) round($x - $ox), (int) round($y - $oy), (string) ($p['label'] ?? ''), (string) ($p['type'] ?? 'visit'));
            }
            $this->drawAttribution($img, $width, $height);

            ob_start();
            imagepng($img, null, 6);
            $png = ob_get_clean();
            imagedestroy($img);

            return $png ? 'data:image/png;base64,' . base64_encode($png) : null;
        } catch (\Throwable $e) {
            $this->error = 'error ' . class_basename($e) . ': ' . mb_substr($e->getMessage(), 0, 120);
            Log::warning('StaticMapImage gagal: ' . $e->getMessage());

            return null;
        }
    }

    /** Zoom terbesar (maks 17) yang membuat semua titik muat di kanvas dengan margin. */
    public function pickZoom(array $latLngs, int $width, int $height, int $pad = 46): int
    {
        for ($z = 17; $z >= 2; $z--) {
            $xs = $ys = [];
            foreach ($latLngs as [$lat, $lng]) {
                [$x, $y] = $this->px($lat, $lng, $z);
                $xs[] = $x;
                $ys[] = $y;
            }
            if ((max($xs) - min($xs)) <= $width - 2 * $pad && (max($ys) - min($ys)) <= $height - 2 * $pad) {
                return min($z, count($latLngs) === 1 ? 16 : 17);
            }
        }

        return 2;
    }

    /** Lat/lng -> piksel dunia (Web Mercator) pada zoom $z. */
    public function px(float $lat, float $lng, int $z): array
    {
        $n = self::TILE * (2 ** $z);
        $lat = max(-85.0511, min(85.0511, $lat));
        $s = sin(deg2rad($lat));

        return [
            ($lng + 180) / 360 * $n,
            (0.5 - log((1 + $s) / (1 - $s)) / (4 * M_PI)) * $n,
        ];
    }

    protected function straightPath(array $points): array
    {
        return array_map(fn ($p) => [(float) $p['lat'], (float) $p['lng']], $points);
    }

    /** Garis ikut jalan (OSRM). Gagal/timeout = null, pemanggil pakai garis lurus. */
    protected function roadPath(array $points): ?array
    {
        $points = array_slice($points, 0, 25);
        $coords = implode(';', array_map(fn ($p) => round((float) $p['lng'], 6) . ',' . round((float) $p['lat'], 6), $points));
        $key = 'staticmap:osrm:' . md5($coords);

        try {
            $cached = Cache::get($key);
            if (is_array($cached)) {
                return $cached;
            }

            $res = Http::timeout((int) config('services.osrm.timeout', 6))
                ->get(rtrim((string) config('services.osrm.url'), '/') . '/route/v1/driving/' . $coords, [
                    'overview' => 'full', 'geometries' => 'geojson',
                ]);
            $geo = $res->ok() ? $res->json('routes.0.geometry.coordinates') : null;
            if (! is_array($geo) || count($geo) < 2) {
                return null;
            }
            $path = array_map(fn ($c) => [(float) $c[1], (float) $c[0]], $geo);
            Cache::put($key, $path, now()->addDays(7));

            return $path;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Ambil semua tile yang menutup kanvas: cache dulu, sisanya paralel. */
    protected function fetchTiles(int $z, float $ox, float $oy, int $width, int $height): array
    {
        $n = 2 ** $z;
        $x0 = (int) floor($ox / self::TILE);
        $x1 = (int) floor(($ox + $width) / self::TILE);
        $y0 = max(0, (int) floor($oy / self::TILE));
        $y1 = min($n - 1, (int) floor(($oy + $height) / self::TILE));

        $have = [];
        $missing = [];
        for ($x = $x0; $x <= $x1; $x++) {
            for ($y = $y0; $y <= $y1; $y++) {
                $wx = (($x % $n) + $n) % $n;
                $key = "staticmap:tile:{$z}:{$wx}:{$y}";
                $hit = null;
                try {
                    $hit = Cache::get($key);
                } catch (\Throwable $e) {
                }
                $t = ['x' => $x, 'y' => $y, 'wx' => $wx, 'key' => $key];
                if (is_string($hit) && $hit !== '') {
                    $have[] = $t + ['body' => base64_decode($hit)];
                } else {
                    $missing[] = $t;
                }
            }
        }

        if ($missing) {
            $tpl = (string) config('services.static_map.tile_url');
            $ua = (string) config('services.static_map.user_agent');
            try {
                $responses = Http::pool(function (Pool $pool) use ($missing, $tpl, $ua, $z) {
                    foreach ($missing as $t) {
                        $url = str_replace(['{z}', '{x}', '{y}'], [$z, $t['wx'], $t['y']], $tpl);
                        $pool->as($t['key'])->withHeaders(['User-Agent' => $ua])->timeout(6)->get($url);
                    }
                });
            } catch (\Throwable $e) {
                $responses = [];
                $this->error = 'tile peta gagal diambil: ' . mb_substr($e->getMessage(), 0, 100);
            }
            foreach ($missing as $t) {
                $r = $responses[$t['key']] ?? null;
                if ($r instanceof Response && ! $r->ok()) {
                    $this->error = $this->error ?: 'server tile membalas HTTP ' . $r->status();
                } elseif (! $r instanceof Response && ! $this->error) {
                    $this->error = 'koneksi ke server tile gagal / timeout';
                }
                if ($r instanceof Response && $r->ok() && $r->body() !== '') {
                    try {
                        Cache::put($t['key'], base64_encode($r->body()), now()->addDays(14));
                    } catch (\Throwable $e) {
                    }
                    $have[] = $t + ['body' => $r->body()];
                }
            }
        }

        return $have;
    }

    protected function drawPath($img, array $path, int $z, float $ox, float $oy): void
    {
        if (count($path) < 2) {
            return;
        }
        $xy = array_map(function ($p) use ($z, $ox, $oy) {
            [$x, $y] = $this->px($p[0], $p[1], $z);

            return [(int) round($x - $ox), (int) round($y - $oy)];
        }, $path);

        $white = imagecolorallocate($img, 255, 255, 255);
        $blue = imagecolorallocate($img, 74, 144, 226);
        foreach ([[$white, 7], [$blue, 4]] as [$color, $thick]) {
            imagesetthickness($img, $thick);
            for ($i = 1; $i < count($xy); $i++) {
                imageline($img, $xy[$i - 1][0], $xy[$i - 1][1], $xy[$i][0], $xy[$i][1], $color);
            }
        }
        imagesetthickness($img, 1);
    }

    protected function drawPin($img, int $x, int $y, string $label, string $type): void
    {
        [$r, $g, $b] = match ($type) {
            'start' => [5, 150, 105],
            'end' => [71, 85, 105],
            'off' => [245, 158, 11],
            default => [74, 144, 226],
        };
        imagefilledellipse($img, $x, $y + 1, 32, 32, imagecolorallocatealpha($img, 0, 0, 0, 95)); // bayang
        imagefilledellipse($img, $x, $y, 30, 30, imagecolorallocate($img, 255, 255, 255));
        imagefilledellipse($img, $x, $y, 24, 24, imagecolorallocate($img, $r, $g, $b));

        $white = imagecolorallocate($img, 255, 255, 255);
        $font = resource_path('fonts/stamp.ttf');
        if (function_exists('imagettftext') && is_file($font)) {
            $size = strlen($label) > 1 ? 9 : 11;
            $box = imagettfbbox($size, 0, $font, $label);
            $tw = abs($box[2] - $box[0]);
            $th = abs($box[5] - $box[1]);
            imagettftext($img, $size, 0, (int) round($x - $tw / 2 - ($box[0] ?? 0)), (int) round($y + $th / 2), $white, $font, $label);
        } else {
            imagestring($img, 3, $x - (int) (strlen($label) * 3), $y - 7, $label, $white);
        }
    }

    protected function drawAttribution($img, int $w, int $h): void
    {
        $text = '(c) OpenStreetMap contributors';
        imagealphablending($img, true);
        imagefilledrectangle($img, $w - 190, $h - 16, $w, $h, imagecolorallocatealpha($img, 255, 255, 255, 40));
        imagestring($img, 2, $w - 186, $h - 14, $text, imagecolorallocate($img, 60, 60, 60));
    }
}
