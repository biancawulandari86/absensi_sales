@extends('pdf.layouts.report')

@php
    $fmt = fn ($n, $d = 0) => number_format($n, $d, ',', '.');
    $red = collect($rows)->filter(fn ($r) => collect($r['flags'])->contains('level', 'red'))->count();
    $amber = collect($rows)->filter(fn ($r) => ! collect($r['flags'])->contains('level', 'red') && collect($r['flags'])->contains('level', 'amber'))->count();
@endphp

@section('title', 'Audit Km vs Liter BBM')
@section('subtitle')
    {{ $from->format('d/m/Y') }} &ndash; {{ $to->format('d/m/Y') }} &middot; Toleransi {{ $tolerance }}%
@endsection

@section('content')
    <table class="kpi">
        <tr>
            <td><div class="lbl">Kendaraan</div><div class="val">{{ count($rows) }}</div></td>
            <td><div class="lbl">Total klaim</div><div class="val">{{ collect($rows)->sum('claims') }}</div></td>
            <td><div class="lbl">Total biaya</div><div class="val" style="font-size:12px">Rp {{ $fmt(collect($rows)->sum('total_amount')) }}</div></td>
            <td class="warn"><div class="lbl">Perlu dicek (merah)</div><div class="val">{{ $red }}</div></td>
            <td class="warn"><div class="lbl">Waspada (kuning)</div><div class="val">{{ $amber }}</div></td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>Kendaraan</th><th>Pemakai</th><th class="c">Klaim</th><th class="r">Total</th><th class="r">Km odometer</th>
                <th class="r">Km GPS</th><th class="r">Liter wajar</th><th class="r">Liter nota</th><th>Catatan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $r)
                @php $v = $r['vehicle']; @endphp
                <tr class="{{ $loop->even ? 'alt' : '' }}">
                    <td><b>{{ $v->plate }}</b><br><span class="muted">{{ $fmt($v->km_per_liter, 1) }} km/L</span></td>
                    <td>{{ $v->user?->name ?? '-' }}</td>
                    <td class="c">{{ $r['claims'] }}</td>
                    <td class="r nowrap">Rp {{ $fmt($r['total_amount']) }}</td>
                    <td class="r nowrap">{{ $r['odo_km'] !== null ? $fmt($r['odo_km']) . ' km' : '-' }}</td>
                    <td class="r nowrap">{{ $r['gps_km'] !== null ? $fmt($r['gps_km'], 1) . ' km' . ($r['gps_estimated'] ? ' (est.)' : '') : '-' }}</td>
                    <td class="r nowrap">{{ $r['liters_expected'] !== null ? $fmt($r['liters_expected'], 2) . ' L' : '-' }}</td>
                    <td class="r nowrap">{{ $r['liters_bought'] !== null ? $fmt($r['liters_bought'], 2) . ' L' : '-' }}@if($r['liters_diff_pct'] !== null)<br><span class="muted">{{ $r['liters_diff_pct'] > 0 ? '+' : '' }}{{ $fmt($r['liters_diff_pct'], 1) }}%</span>@endif</td>
                    <td>
                        @foreach($r['flags'] as $f)
                            <div class="{{ $f['level'] }}">{{ $f['text'] }}</div>
                        @endforeach
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="note">Hanya klaim disetujui. Km GPS = jarak jalan titik kerja + kunjungan (batas bawah). Merah = selisih melewati toleransi, kuning = waspada.</p>
@endsection
