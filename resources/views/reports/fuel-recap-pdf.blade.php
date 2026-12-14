@php $fmt = fn ($n, $d = 0) => number_format($n, $d, ',', '.'); @endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Rekap BBM</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; }
        .header { text-align: center; margin-bottom: 14px; }
        .header h1 { margin: 0; font-size: 16px; text-transform: uppercase; }
        .header p { margin: 4px 0; color: #666; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 6px; text-align: left; }
        th { background-color: #f4f4f4; font-weight: bold; }
        tfoot td { font-weight: bold; background-color: #f9f9f9; }
        .note { margin-top: 10px; color: #666; font-size: 9px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Rekap Klaim BBM {{ $period === 'week' ? 'Mingguan' : 'Bulanan' }}</h1>
        <p>Periode: {{ \Carbon\Carbon::parse($from)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($to)->format('d/m/Y') }}</p>
    </div>
    <table>
        <thead>
            <tr><th>Periode</th><th>Nama</th><th>Peran</th><th>Klaim</th><th>Liter</th><th>Total</th><th>Menunggu</th></tr>
        </thead>
        <tbody>
            @foreach($rows as $r)
                <tr>
                    <td>{{ $r['label'] }}</td>
                    <td>{{ $r['user'] }}</td>
                    <td>{{ $r['role'] }}</td>
                    <td>{{ $r['claims'] }}</td>
                    <td>{{ $fmt($r['liters'], 2) }} L</td>
                    <td>Rp {{ $fmt($r['total']) }}</td>
                    <td>{{ $r['pending_claims'] ? $r['pending_claims'] . ' klaim · Rp ' . $fmt($r['pending_total']) : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3">Total</td>
                <td>{{ $totals['claims'] }}</td>
                <td>{{ $fmt($totals['liters'], 2) }} L</td>
                <td>Rp {{ $fmt($totals['total']) }}</td>
                <td>{{ $totals['pending_claims'] }} klaim · Rp {{ $fmt($totals['pending_total']) }}</td>
            </tr>
        </tfoot>
    </table>
    <p class="note">Total hanya klaim disetujui. Klaim menunggu dihitung terpisah, klaim ditolak tidak dihitung. Dicetak {{ now()->format('d/m/Y H:i') }}.</p>
</body>
</html>
