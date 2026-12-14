@php
    use App\Services\DailyRouteReport as R;
    $t = $data['totals'];
    $km = fn ($m) => $m === null ? '-' : \App\Support\Geo::format($m);
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Rute Harian</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; }
        .header { text-align: center; margin-bottom: 14px; }
        .header h1 { margin: 0; font-size: 17px; text-transform: uppercase; }
        .header p { margin: 4px 0; color: #666; }
        .sum { width: 100%; margin-bottom: 14px; border-collapse: collapse; }
        .sum td { border: 1px solid #ddd; padding: 6px 8px; text-align: center; }
        .sum .lbl { font-size: 9px; color: #666; }
        .sum .val { font-size: 14px; font-weight: bold; }
        table.d { width: 100%; border-collapse: collapse; }
        table.d th { background: #f0f0f0; border: 1px solid #ccc; padding: 5px; text-align: left; }
        table.d td { border: 1px solid #ddd; padding: 5px; vertical-align: top; }
        tfoot td { font-weight: bold; background: #fafafa; }
        .note { margin-top: 10px; font-size: 9px; color: #666; }
        .flag { color: #b91c1c; font-size: 9px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Laporan Rute Harian</h1>
        <p>{{ $sales->name }} &middot; {{ \Carbon\Carbon::parse($date)->translatedFormat('l, d F Y') }}</p>
    </div>

    <table class="sum">
        <tr>
            <td><div class="lbl">Kunjungan</div><div class="val">{{ $data['visit_count'] }}</div></td>
            <td><div class="lbl">Total jarak jalan{{ $t['estimated'] ? ' (sebagian estimasi)' : '' }}</div><div class="val">{{ $km($t['distance_m']) }}</div></td>
            <td><div class="lbl">Waktu di lokasi</div><div class="val">{{ R::minutesText($t['dwell_min']) }}</div></td>
            <td><div class="lbl">Waktu perjalanan</div><div class="val">{{ R::minutesText($t['travel_min']) }}</div></td>
            <td><div class="lbl">Total di lapangan</div><div class="val">{{ R::minutesText($t['span_min']) }}</div></td>
        </tr>
    </table>

    <table class="d">
        <thead>
            <tr>
                <th>Titik</th><th>Lokasi</th><th>Tiba</th><th>Selesai</th><th>Di lokasi</th>
                <th>Jarak dari titik sebelumnya</th><th>Tempuh nyata</th><th>Est. mobil</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data['rows'] as $r)
                <tr>
                    <td><b>{{ $r['label'] }}</b></td>
                    <td>
                        {{ $r['title'] }}
                        @if($r['close_label'])<span class="flag">[{{ $r['close_label'] }}]</span>@endif
                        @if($r['type'] === 'off')<span class="flag">[Di luar lokasi]</span>@endif
                        @if($r['sub'])<br><span style="color:#666">{{ \Illuminate\Support\Str::limit($r['sub'], 80) }}</span>@endif
                    </td>
                    <td>{{ $r['arrive']->format('H:i') }}</td>
                    <td>{{ $r['depart'] && $r['depart']->ne($r['arrive']) ? $r['depart']->format('H:i') : '-' }}</td>
                    <td>{{ R::minutesText($r['dwell_min']) }}</td>
                    <td>{{ $km($r['leg_m']) }}{{ $r['leg_estimated'] ? ' (est.)' : '' }}</td>
                    <td>{{ R::minutesText($r['travel_min']) }}</td>
                    <td>{{ R::minutesText($r['drive_min']) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4">Total</td>
                <td>{{ R::minutesText($t['dwell_min']) }}</td>
                <td>{{ $km($t['distance_m']) }}</td>
                <td>{{ R::minutesText($t['travel_min']) }}</td>
                <td>{{ R::minutesText($t['drive_min']) }}</td>
            </tr>
        </tfoot>
    </table>

    <p class="note">
        Jarak = jarak jalan (OSRM); "(est.)" = garis lurus &times; {{ config('services.osrm.fallback_factor') }}. Tempuh nyata = jam selesai titik sebelumnya sampai jam tiba (termasuk jeda). Est. mobil = lama berkendara menurut OSRM, tanpa macet.
        @if($data['forced_count']) {{ $data['forced_count'] }} kunjungan lupa check-out / ditutup otomatis: waktu tidak dihitung. @endif
        Dibuat: {{ now()->translatedFormat('d F Y H:i') }}
    </p>
</body>
</html>
