<?php

namespace App\Services;

use Carbon\Carbon;

/**
 * Cap timestamp + GPS langsung ke piksel foto di SERVER (jam server, bukan jam HP).
 * Foto dari kamera live dikirim sebagai base64; hasil akhir yang disimpan sudah
 * bertinta teks sehingga tidak bisa diganti timestamp-nya lewat HP/form.
 *
 * Bila ekstensi GD tidak ada (mis. runtime vercel-php), pakai foto yang sudah
 * dicap di browser (canvas) sebagai cadangan.
 */
class PhotoStampService
{
    public function gdAvailable(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatefromstring') && function_exists('imagejpeg');
    }

    /**
     * @param string $rawBase64     Foto mentah dari kamera (data URL atau base64 polos)
     * @param string|null $stampedBase64 Foto yang sudah dicap di browser (cadangan bila GD tidak ada)
     * @param array  $lines         Baris teks cap (maks 4)
     * @return array{0:string,1:string,2:string} [binary jpeg, sha256, sumber cap: server|client|none]
     */
    public function process(string $rawBase64, ?string $stampedBase64, array $lines): array
    {
        $raw = $this->decode($rawBase64);

        if ($this->gdAvailable()) {
            $stamped = $this->stamp($raw, $lines);
            if ($stamped !== null) {
                return [$stamped, hash('sha256', $stamped), 'server'];
            }
        }

        if ($stampedBase64) {
            $client = $this->decode($stampedBase64);
            return [$client, hash('sha256', $client), 'client'];
        }

        return [$raw, hash('sha256', $raw), 'none'];
    }

    public function decode(string $base64): string
    {
        $image = preg_replace('#^data:image/\w+;base64,#i', '', $base64);
        $image = str_replace(' ', '+', $image);
        $data = base64_decode($image, true);

        if ($data === false || $data === '') {
            throw new \RuntimeException('Data foto tidak valid');
        }

        return $data;
    }

    /** Gambar bar cap di bawah foto. Return JPEG binary, atau null bila gagal. */
    public function stamp(string $binary, array $lines): ?string
    {
        $src = @imagecreatefromstring($binary);
        if (!$src) {
            return null;
        }

        $w = imagesx($src);
        $h = imagesy($src);

        // Batasi sisi terpanjang 1280 px (hemat ukuran upload/storage)
        $max = 1280;
        if (max($w, $h) > $max) {
            $scale = $max / max($w, $h);
            $nw = (int) round($w * $scale);
            $nh = (int) round($h * $scale);
            $resized = imagecreatetruecolor($nw, $nh);
            imagecopyresampled($resized, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($src);
            $src = $resized;
            $w = $nw;
            $h = $nh;
        }

        $lines = array_values(array_filter(array_map(fn ($l) => trim((string) $l), $lines), fn ($l) => $l !== ''));
        $lines = array_slice($lines, 0, 4);

        $font = resource_path('fonts/stamp.ttf');
        $useTtf = function_exists('imagettftext') && is_file($font);

        $size = max(11, (int) round($w / 34));       // ukuran font relatif lebar foto
        $lineH = (int) round($size * 1.55);
        $pad = (int) round($size * 0.7);
        $barH = $pad * 2 + $lineH * count($lines);

        // Bar semi-transparan
        imagealphablending($src, true);
        $black = imagecolorallocatealpha($src, 0, 0, 0, 38); // 0 opak .. 127 transparan
        imagefilledrectangle($src, 0, $h - $barH, $w, $h, $black);

        $white = imagecolorallocate($src, 255, 255, 255);
        $accent = imagecolorallocate($src, 125, 190, 255);

        foreach ($lines as $i => $text) {
            $y = $h - $barH + $pad + $lineH * $i;
            $color = $i === 0 ? $accent : $white;

            if ($useTtf) {
                $text = $this->fit($text, $w - $pad * 2, $size, $font);
                imagettftext($src, $size, 0, $pad, $y + $size + 2, $color, $font, $text);
            } else {
                imagestring($src, 5, $pad, $y, mb_substr($text, 0, (int) floor(($w - $pad * 2) / 9)), $color);
            }
        }

        ob_start();
        imagejpeg($src, null, 85);
        $out = ob_get_clean();
        imagedestroy($src);

        return $out ?: null;
    }

    /** Potong teks dengan "..." supaya muat lebar bar. */
    protected function fit(string $text, int $maxWidth, int $size, string $font): string
    {
        $width = function (string $t) use ($size, $font) {
            $box = imagettfbbox($size, 0, $font, $t);
            return $box ? abs($box[2] - $box[0]) : 0;
        };

        if ($width($text) <= $maxWidth) {
            return $text;
        }

        while (mb_strlen($text) > 4 && $width($text . '...') > $maxWidth) {
            $text = mb_substr($text, 0, -1);
        }

        return $text . '...';
    }

    /** Susun baris cap standar (dipakai absen + kunjungan). Waktu = jam server. */
    public function lines(string $label, string $userName, float $lat, float $lng, ?float $accuracy, ?string $address = null, ?string $extra = null, ?Carbon $at = null): array
    {
        $at = ($at ?? Carbon::now());
        $tz = $at->format('T') ?: config('app.timezone');
        $tzLabel = $tz === '+07' ? 'WIB' : ($tz === '+08' ? 'WITA' : ($tz === '+09' ? 'WIT' : $tz));

        $coord = number_format($lat, 6, '.', '') . ', ' . number_format($lng, 6, '.', '');
        if ($accuracy !== null) {
            $coord .= ' (+/-' . round($accuracy) . ' m)';
        }

        return [
            $label . '  ' . $at->format('d M Y H:i:s') . ' ' . $tzLabel,
            $userName . ($extra ? '  |  ' . $extra : ''),
            $coord,
            $address ? mb_substr($address, 0, 140) : '',
        ];
    }
}
