@extends('pdf.layouts.report')

@php $fmt = fn ($n, $d = 0) => number_format($n, $d, ',', '.'); @endphp

@section('title', 'Rekap Klaim BBM ' . ($period === 'week' ? 'Mingguan' : 'Bulanan'))
@section('subtitle')
    {{ \Carbon\Carbon::parse($from)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($to)->format('d/m/Y') }}
@endsection

@section('content')
    <table class="kpi">
        <tr>
            <td><div class="lbl">Klaim disetujui</div><div class="val">{{ $totals['claims'] }}</div></td>
            <td><div class="lbl">Total liter</div><div class="val">{{ $fmt($totals['liters'], 2) }} L</div></td>
            <td><div class="lbl">Total biaya</div><div class="val" style="font-size:12px">Rp {{ $fmt($totals['total']) }}</div></td>
            <td class="warn"><div class="lbl">Menunggu</div><div class="val" style="font-size:11px">{{ $totals['pending_claims'] }} klaim<br>Rp {{ $fmt($totals['pending_total']) }}</div></td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr><th>Periode</th><th>Nama</th><th>Peran</th><th class="c">Klaim</th><th class="r">Liter</th><th class="r">Total</th><th>Menunggu</th></tr>
        </thead>
        <tbody>
            @foreach($rows as $r)
                <tr class="{{ $loop->even ? 'alt' : '' }}">
                    <td class="nowrap">{{ $r['label'] }}</td>
                    <td><b>{{ $r['user'] }}</b></td>
                    <td>{{ $r['role'] }}</td>
                    <td class="c">{{ $r['claims'] }}</td>
                    <td class="r nowrap">{{ $fmt($r['liters'], 2) }} L</td>
                    <td class="r nowrap">Rp {{ $fmt($r['total']) }}</td>
                    <td>{{ $r['pending_claims'] ? $r['pending_claims'] . ' klaim · Rp ' . $fmt($r['pending_total']) : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3">Total</td>
                <td class="c">{{ $totals['claims'] }}</td>
                <td class="r">{{ $fmt($totals['liters'], 2) }} L</td>
                <td class="r">Rp {{ $fmt($totals['total']) }}</td>
                <td>{{ $totals['pending_claims'] }} klaim · Rp {{ $fmt($totals['pending_total']) }}</td>
            </tr>
        </tfoot>
    </table>

    <p class="note">Total hanya klaim disetujui. Klaim menunggu dihitung terpisah, klaim ditolak tidak dihitung.</p>
@endsection
