@extends('pdf.layouts.report')

@php
    use App\Services\DailyRouteReport as R;
    $t = $data['totals'];
    $km = fn ($m) => $m === null ? '-' : \App\Support\Geo::format($m);
@endphp

@section('title', 'Laporan Rute Harian')
@section('subtitle')
    {{ $sales->name }} &middot; {{ \Carbon\Carbon::parse($date)->translatedFormat('l, d F Y') }}
@endsection

@section('content')
    <table class="kpi">
        <tr>
            <td><div class="lbl">Kunjungan</div><div class="val">{{ $data['visit_count'] }}</div></td>
            <td><div class="lbl">Jarak jalan{{ $t['estimated'] ? ' (sebagian est.)' : '' }}</div><div class="val">{{ $km($t['distance_m']) }}</div></td>
            <td><div class="lbl">Waktu di lokasi</div><div class="val">{{ R::minutesText($t['dwell_min']) }}</div></td>
            <td><div class="lbl">Waktu perjalanan</div><div class="val">{{ R::minutesText($t['travel_min']) }}</div></td>
            <td><div class="lbl">Total di lapangan</div><div class="val">{{ R::minutesText($t['span_min']) }}</div></td>
        </tr>
    </table>

    @if(!empty($map))
        <img class="map" src="{{ $map }}" alt="Peta rute">
        <div class="legend">Hijau = mulai kerja &middot; Biru = kunjungan &middot; Oranye = di luar lokasi &middot; Abu = selesai kerja. Huruf pada peta = kolom Titik.</div>
    @elseif(!empty($map_error))
        <div class="legend"><b>Peta tidak dibuat:</b> {{ $map_error }}.</div>
    @endif

    <table class="data">
        <thead>
            <tr>
                <th class="c" style="width:28px">Titik</th><th>Lokasi</th><th class="c">Tiba</th><th class="c">Selesai</th><th class="c">Di lokasi</th>
                <th class="r">Jarak dari titik sebelumnya</th><th class="c">Tempuh nyata</th><th class="c">Est. mobil</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data['rows'] as $r)
                <tr class="{{ $loop->even ? 'alt' : '' }}">
                    <td class="c"><span class="pin {{ $r['type'] === 'off' ? 'off' : '' }}">{{ $r['label'] }}</span></td>
                    <td>
                        <b>{{ $r['title'] }}</b>
                        @if($r['close_label']) <span class="badge b-red">{{ $r['close_label'] }}</span>@endif
                        @if($r['type'] === 'off') <span class="badge b-amber">Di luar lokasi</span>@endif
                        @if($r['sub'])<br><span class="muted">{{ \Illuminate\Support\Str::limit($r['sub'], 90) }}</span>@endif
                    </td>
                    <td class="c">{{ $r['arrive']->format('H:i') }}</td>
                    <td class="c">{{ $r['depart'] && $r['depart']->ne($r['arrive']) ? $r['depart']->format('H:i') : '-' }}</td>
                    <td class="c">{{ R::minutesText($r['dwell_min']) }}</td>
                    <td class="r nowrap">{{ $km($r['leg_m']) }}{{ $r['leg_estimated'] ? ' (est.)' : '' }}</td>
                    <td class="c">{{ R::minutesText($r['travel_min']) }}</td>
                    <td class="c">{{ R::minutesText($r['drive_min']) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4">Total</td>
                <td class="c">{{ R::minutesText($t['dwell_min']) }}</td>
                <td class="r">{{ $km($t['distance_m']) }}</td>
                <td class="c">{{ R::minutesText($t['travel_min']) }}</td>
                <td class="c">{{ R::minutesText($t['drive_min']) }}</td>
            </tr>
        </tfoot>
    </table>

    <p class="note">
        Jarak = jarak jalan (OSRM); "(est.)" = garis lurus &times; {{ config('services.osrm.fallback_factor') }}. Tempuh nyata = jam selesai titik sebelumnya sampai jam tiba (termasuk jeda). Est. mobil = lama berkendara menurut OSRM, tanpa macet.
        @if($data['forced_count']) {{ $data['forced_count'] }} kunjungan lupa check-out / ditutup otomatis: waktu tidak dihitung. @endif
    </p>
@endsection
