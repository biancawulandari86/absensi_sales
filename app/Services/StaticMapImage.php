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
 * GD mati = peta skema SVG (titik + garis, tanpa peta dasar). Tile tidak terjangkau / error = return null, PDF tetap jalan tanpa peta.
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

        $points = array_values(array_filter($points, fn ($p) => isset($p['lat'], $p['lng'])
            && Geo::validCoordinates((float) $p['lat'], (float) $p['lng'])));
        if (! $points) {
            $this->error = 'tidak ada titik dengan koordinat valid';

            return null;
        }

        // Tanpa GD (mis. vercel-php): peta skema SVG (Dompdf bisa render SVG tanpa GD). Titik + garis rute, tanpa peta dasar.
        if (! $this->available()) {
            return $this->renderSvg($points, $width, $height, $line);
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

    /** Peta skema SVG (tanpa GD, tanpa tile). Garis rute ikut jalan (OSRM) bila tersedia. */
    protected function renderSvg(array $points, int $width, int $height, bool $line): ?string
    {
        try {
            $path = $line && count($points) > 1 ? ($this->roadPath($points) ?? $this->straightPath($points)) : [];

            // Peta dasar: tile JPEG (Dompdf tanpa GD hanya bisa JPEG; PNG = exception). Gagal = peta skema polos.
            // Kanvas = kelipatan tile utuh (svg-lib tidak mendukung clip, tile yang keluar kotak akan bocor ke halaman).
            $frame = null;
            $tpl = (string) config('services.static_map.jpeg_tile_url');
            if ($tpl !== '') {
                $all = array_merge(array_map(fn ($p) => [(float) $p['lat'], (float) $p['lng']], $points), $path);
                $win = $this->tileWindow($all, 4, $height > 280 ? 2 : 1);
                $tiles = array_values(array_filter(
                    $this->fetchTiles($win['z'], $win['ox'], $win['oy'], $win['w'], $win['h'], $tpl),
                    fn ($t) => str_starts_with((string) $t['body'], "\xFF\xD8") // hanya JPEG
                        && $t['x'] * self::TILE >= $win['ox'] && $t['x'] * self::TILE < $win['ox'] + $win['w']   // hanya tile di dalam kanvas
                        && $t['y'] * self::TILE >= $win['oy'] && $t['y'] * self::TILE < $win['oy'] + $win['h']
                ));
                if ($tiles) {
                    $frame = ['z' => $win['z'], 'ox' => $win['ox'], 'oy' => $win['oy'], 'tiles' => $tiles];
                    $width = $win['w'];
                    $height = $win['h'];
                } else {
                    Log::info('StaticMapImage: tile JPEG tidak tersedia, pakai peta skema polos. ' . ($this->error ?? ''));
                }
            }
            $this->error = null;

            $svg = $this->buildSvg($points, $path, $width, $height, $frame, (string) config('services.static_map.jpeg_attribution'));

            return 'data:image/svg+xml;base64,' . base64_encode($svg);
        } catch (\Throwable $e) {
            $this->error = 'error ' . class_basename($e) . ': ' . mb_substr($e->getMessage(), 0, 120);
            Log::warning('StaticMapImage SVG gagal: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Susun SVG: latar + grid, garis rute (putih + biru), pin bernomor, skala jarak.
     * Murni hitungan (tanpa HTTP/GD) supaya bisa dites sendiri.
     *
     * @param  array  $points  [['lat','lng','label','type'], ...]
     * @param  array  $path    [[lat,lng], ...] jalur garis (boleh kosong)
     * @param  array|null  $frame  ['z','ox','oy','tiles'=>[['x','y','body'(JPEG)]]] = pakai peta dasar tile pada zoom bulat; null = skema polos (fit otomatis)
     */
    public function buildSvg(array $points, array $path, int $width, int $height, ?array $frame = null, string $attribution = ''): string
    {
        $ll = array_map(fn ($p) => [(float) $p['lat'], (float) $p['lng']], $points);
        $all = array_merge($ll, $path);
        $z = 20;

        $xs = $ys = [];
        foreach ($all as [$lat, $lng]) {
            [$x, $y] = $this->px($lat, $lng, $z);
            $xs[] = $x;
            $ys[] = $y;
        }
        $midLat = array_sum(array_column($ll, 0)) / count($ll);
        $mpp0 = 40075016.686 * cos(deg2rad($midLat)) / (self::TILE * (2 ** $z)); // meter per piksel dunia
        $minSpan = 500 / max($mpp0, 1e-9); // minimal ±250 m supaya titik kembar tidak diperbesar tak hingga
        $spanX = max(max($xs) - min($xs), $minSpan);
        $spanY = max(max($ys) - min($ys), $minSpan * $height / $width);
        $cx = (min($xs) + max($xs)) / 2;
        $cy = (min($ys) + max($ys)) / 2;

        $pad = 50;
        $scale = min(($width - 2 * $pad) / $spanX, ($height - 2 * $pad) / $spanY);
        if ($frame) {
            // Proyeksi sama dengan tile: piksel dunia pada zoom bulat dikurangi offset kanvas
            $z = (int) $frame['z'];
            $cx = $frame['ox'] + $width / 2;
            $cy = $frame['oy'] + $height / 2;
            $scale = 1.0;
            $mpp0 = 40075016.686 * cos(deg2rad($midLat)) / (self::TILE * (2 ** $z));
        }
        $to = function (float $lat, float $lng) use ($z, $cx, $cy, $scale, $width, $height): array {
            [$x, $y] = $this->px($lat, $lng, $z);

            return [round(($x - $cx) * $scale + $width / 2, 1), round(($y - $cy) * $scale + $height / 2, 1)];
        };

        $o = [];
        $o[] = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="' . $width . '" height="' . $height . '" viewBox="0 0 ' . $width . ' ' . $height . '">';
        $o[] = '<rect x="0" y="0" width="' . $width . '" height="' . $height . '" fill="#eef2f7"/>';
        if ($frame) {
            $o[] = '<defs><clipPath id="cv"><rect x="0" y="0" width="' . $width . '" height="' . $height . '"/></clipPath></defs><g clip-path="url(#cv)">';
            foreach ($frame['tiles'] as $t) {
                $o[] = '<image x="' . (int) round($t['x'] * self::TILE - $frame['ox']) . '" y="' . (int) round($t['y'] * self::TILE - $frame['oy'])
                    . '" width="' . self::TILE . '" height="' . self::TILE . '" xlink:href="data:image/jpeg;base64,' . base64_encode($t['body']) . '"/>';
            }
            $o[] = '</g>';
        } else {
            for ($gx = 50; $gx < $width; $gx += 50) {
                $o[] = '<line x1="' . $gx . '" y1="0" x2="' . $gx . '" y2="' . $height . '" stroke="#dde4ee" stroke-width="1"/>';
            }
            for ($gy = 50; $gy < $height; $gy += 50) {
                $o[] = '<line x1="0" y1="' . $gy . '" x2="' . $width . '" y2="' . $gy . '" stroke="#dde4ee" stroke-width="1"/>';
            }
        }

        // Garis rute (maks ±400 titik)
        if (count($path) > 1) {
            $step = max(1, (int) ceil(count($path) / 400));
            $d = '';
            foreach ($path as $i => [$lat, $lng]) {
                if ($i % $step !== 0 && $i !== count($path) - 1) {
                    continue;
                }
                [$x, $y] = $to($lat, $lng);
                $d .= ($d === '' ? 'M' : ' L') . $x . ' ' . $y;
            }
            $o[] = '<path d="' . $d . '" fill="none" stroke="#ffffff" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/>';
            $o[] = '<path d="' . $d . '" fill="none" stroke="#4a90e2" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>';
        }

        // Pin: titik yang menumpuk digeser mendatar supaya semua huruf terbaca
        $placed = [];
        $pins = [];
        foreach ($points as $i => $p) {
            [$x, $y] = $to((float) $p['lat'], (float) $p['lng']);
            $n = 0;
            foreach ($placed as [$px, $py]) {
                if (abs($px - $x) < 18 && abs($py - $y) < 18) {
                    $n++;
                }
            }
            $placed[] = [$x, $y];
            $pins[] = [$x + $n * 26, $y, (string) ($p['label'] ?? ''), (string) ($p['type'] ?? 'visit')];
        }
        foreach ($pins as [$x, $y, $label, $type]) {
            $color = match ($type) {
                'start' => '#059669',
                'end' => '#475569',
                'off' => '#f59e0b',
                default => '#4a90e2',
            };
            $label = htmlspecialchars($label, ENT_XML1);
            $o[] = '<circle cx="' . $x . '" cy="' . $y . '" r="16" fill="#ffffff"/>';
            $o[] = '<circle cx="' . $x . '" cy="' . $y . '" r="13" fill="' . $color . '"/>';
            $o[] = '<text x="' . $x . '" y="' . ($y + 4.5) . '" text-anchor="middle" font-family="Helvetica" font-weight="bold" font-size="' . (strlen($label) > 1 ? 11 : 13) . '" fill="#ffffff">' . $label . '</text>';
        }

        // Skala jarak (kiri bawah)
        $mPerPx = $mpp0 / $scale;
        $bar = 0;
        foreach ([10, 20, 50, 100, 200, 500, 1000, 2000, 5000, 10000, 20000, 50000, 100000, 200000, 500000] as $m) {
            if ($m / $mPerPx <= 160) {
                $bar = $m;
            }
        }
        if ($bar) {
            $len = round($bar / $mPerPx, 1);
            $label = $bar >= 1000 ? ($bar / 1000) . ' km' : $bar . ' m';
            $y = $height - 18;
            $o[] = '<line x1="14" y1="' . $y . '" x2="' . (14 + $len) . '" y2="' . $y . '" stroke="#334155" stroke-width="3"/>';
            $o[] = '<line x1="14" y1="' . ($y - 5) . '" x2="14" y2="' . ($y + 5) . '" stroke="#334155" stroke-width="2"/>';
            $o[] = '<line x1="' . (14 + $len) . '" y1="' . ($y - 5) . '" x2="' . (14 + $len) . '" y2="' . ($y + 5) . '" stroke="#334155" stroke-width="2"/>';
            $o[] = '<text x="' . (14 + $len + 8) . '" y="' . ($y + 4) . '" font-family="Helvetica" font-size="11" fill="#334155">' . $label . '</text>';
        }
        $note = $frame ? ($attribution !== '' ? $attribution : 'Peta dasar') : 'Peta skema (tanpa peta dasar)';
        $o[] = '<rect x="' . ($width - 8 - strlen($note) * 5.4) . '" y="' . ($height - 22) . '" width="' . (strlen($note) * 5.4 + 8) . '" height="16" fill="#ffffff" fill-opacity="0.75"/>';
        $o[] = '<text x="' . ($width - 10) . '" y="' . ($height - 10) . '" text-anchor="end" font-family="Helvetica" font-size="10" fill="#475569">' . htmlspecialchars($note, ENT_XML1) . '</text>';
        $o[] = '<rect x="0.5" y="0.5" width="' . ($width - 1) . '" height="' . ($height - 1) . '" fill="none" stroke="#cbd5e1" stroke-width="1"/>';
        $o[] = '</svg>';

        return implode('', $o);
    }

    /**
     * Jendela tile $cols x $rows (kelipatan utuh) pada zoom terbesar yang memuat semua titik + margin.
     *
     * @return array{z:int,ox:float,oy:float,w:int,h:int}
     */
    public function tileWindow(array $latLngs, int $cols, int $rows, int $pad = 30): array
    {
        $single = count(array_unique(array_map(fn ($p) => round($p[0], 5) . ',' . round($p[1], 5), $latLngs))) === 1;
        for ($z = $single ? 16 : 17; $z >= 2; $z--) {
            $xs = $ys = [];
            foreach ($latLngs as [$lat, $lng]) {
                [$x, $y] = $this->px($lat, $lng, $z);
                $xs[] = $x;
                $ys[] = $y;
            }
            $n = 2 ** $z;
            // Pilih jendela tile yang paling memusatkan titik: margin terkecil ke tepi dibuat sebesar mungkin
            $bestX = $this->bestTileStart(min($xs), max($xs), $cols);
            $bestY = $this->bestTileStart(min($ys), max($ys), $rows);
            if ($bestY['start'] < 0 || $bestY['start'] + $rows > $n) {
                continue;
            }
            if ($bestX['margin'] >= $pad && $bestY['margin'] >= $pad) {
                return ['z' => $z, 'ox' => (float) ($bestX['start'] * self::TILE), 'oy' => (float) ($bestY['start'] * self::TILE), 'w' => $cols * self::TILE, 'h' => $rows * self::TILE];
            }
        }

        return ['z' => 2, 'ox' => 0.0, 'oy' => 0.0, 'w' => $cols * self::TILE, 'h' => $rows * self::TILE];
    }

    /** Indeks tile awal (1 sumbu) yang memuat [$min,$max] dengan margin tepi terbesar. @return array{start:int,margin:float} */
    protected function bestTileStart(float $min, float $max, int $count): array
    {
        $mid = ($min + $max) / 2;
        $c = (int) round($mid / self::TILE - $count / 2);
        $best = ['start' => $c, 'margin' => -INF];
        foreach ([$c - 1, $c, $c + 1] as $start) {
            $margin = min($min - $start * self::TILE, ($start + $count) * self::TILE - $max);
            if ($margin > $best['margin']) {
                $best = ['start' => $start, 'margin' => $margin];
            }
        }

        return $best;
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
    protected function fetchTiles(int $z, float $ox, float $oy, int $width, int $height, ?string $tpl = null): array
    {
        $tpl = $tpl ?: (string) config('services.static_map.tile_url');
        $tplKey = substr(md5($tpl), 0, 8);
        $n = 2 ** $z;
        $x0 = (int) floor($ox / self::TILE);
        $x1 = (int) ceil(($ox + $width) / self::TILE) - 1;
        $y0 = max(0, (int) floor($oy / self::TILE));
        $y1 = min($n - 1, (int) ceil(($oy + $height) / self::TILE) - 1);

        $have = [];
        $missing = [];
        for ($x = $x0; $x <= $x1; $x++) {
            for ($y = $y0; $y <= $y1; $y++) {
                $wx = (($x % $n) + $n) % $n;
                $key = "staticmap:tile:{$tplKey}:{$z}:{$wx}:{$y}";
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
