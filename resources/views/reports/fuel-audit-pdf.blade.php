@php $fmt = fn ($n, $d = 0) => number_format($n, $d, ',', '.'); @endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Audit BBM</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 10px; }
        .header { text-align: center; margin-bottom: 14px; }
        .header h1 { margin: 0; font-size: 16px; text-transform: uppercase; }
        .header p { margin: 4px 0; color: #666; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 5px; text-align: left; vertical-align: top; }
        th { background-color: #f4f4f4; font-weight: bold; }
        .red { color: #b91c1c; }
        .amber { color: #a16207; }
        .info { color: #475569; }
        .note { margin-top: 10px; color: #666; font-size: 9px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Audit Km vs Liter BBM</h1>
        <p>Periode: {{ $from->format('d/m/Y') }} - {{ $to->format('d/m/Y') }} · Toleransi {{ $tolerance }}%</p>
    </div>
    <table>
        <thead>
            <tr>
                <th>Kendaraan</th><th>Pemakai</th><th>Klaim</th><th>Total</th><th>Km odometer</th>
                <th>Km GPS</th><th>Liter wajar</th><th>Liter nota</th><th>Catatan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $r)
                @php $v = $r['vehicle']; @endphp
                <tr>
                    <td>{{ $v->plate }}<br>{{ $fmt($v->km_per_liter, 1) }} km/L</td>
                    <td>{{ $v->user?->name ?? '-' }}</td>
                    <td>{{ $r['claims'] }}</td>
                    <td>Rp {{ $fmt($r['total_amount']) }}</td>
                    <td>{{ $r['odo_km'] !== null ? $fmt($r['odo_km']) . ' km' : '-' }}</td>
                    <td>{{ $r['gps_km'] !== null ? $fmt($r['gps_km'], 1) . ' km' . ($r['gps_estimated'] ? ' (est.)' : '') : '-' }}</td>
                    <td>{{ $r['liters_expected'] !== null ? $fmt($r['liters_expected'], 2) . ' L' : '-' }}</td>
                    <td>{{ $r['liters_bought'] !== null ? $fmt($r['liters_bought'], 2) . ' L' : '-' }}@if($r['liters_diff_pct'] !== null)<br>{{ $r['liters_diff_pct'] > 0 ? '+' : '' }}{{ $fmt($r['liters_diff_pct'], 1) }}%@endif</td>
                    <td>
                        @foreach($r['flags'] as $f)
                            <div class="{{ $f['level'] }}">{{ $f['text'] }}</div>
                        @endforeach
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="note">Hanya klaim disetujui. Km GPS = jarak jalan titik kerja + kunjungan (batas bawah). Dicetak {{ now()->format('d/m/Y H:i') }}.</p>
</body>
</html>
