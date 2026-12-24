@extends('pdf.layouts.report')

@php
    $t = $data['totals'];
    $fmtMin = fn ($m) => $m === null ? '-' : intdiv((int) $m, 60) . 'j ' . ((int) $m % 60) . 'm';
@endphp

@section('title', 'Laporan Kunjungan Sales')
@section('subtitle')
    {{ $sales->name }}{{ $sales->employee_id ? ' (' . $sales->employee_id . ')' : '' }} &middot; {{ $from->translatedFormat('d M Y') }} &ndash; {{ $to->translatedFormat('d M Y') }}
@endsection

@section('content')
    <table class="kpi">
        <tr>
            <td><div class="lbl">Kunjungan</div><div class="val">{{ $t['total'] }}</div></td>
            <td><div class="lbl">Selesai</div><div class="val">{{ $t['done'] }}</div></td>
            <td><div class="lbl">Dokter aktif</div><div class="val">{{ $t['customers'] }}</div></td>
            <td><div class="lbl">Jam kerja</div><div class="val">{{ $fmtMin($t['work_minutes']) }}</div></td>
            <td><div class="lbl">Hari aktif</div><div class="val">{{ $t['days'] }}</div></td>
            <td><div class="lbl">Durasi kunjungan</div><div class="val">{{ $fmtMin($t['minutes']) }}</div></td>
            <td class="warn"><div class="lbl">Di luar lokasi</div><div class="val">{{ $t['off'] }}</div></td>
            <td class="warn"><div class="lbl">Lupa check-out</div><div class="val">{{ $t['forgot'] }}</div></td>
        </tr>
    </table>

    <div class="note">
        Dokter aktif = dokter berbeda yang dikunjungi pada periode ini. Terdaftar aktif atas nama sales: {{ $t['registered'] }}.
        Jam kerja = check-in sampai check-out kerja; hari tanpa check-out tidak dihitung.
    </div>

    @forelse($data['days'] as $day)
        <div class="keep">
            <div class="section">
                {{ $day['date']->translatedFormat('l, d F Y') }}
                <span class="meta">{{ $day['visits']->count() }} kunjungan &middot; jarak {{ $day['distance_text'] }} (garis lurus) &middot; kunjungan {{ $fmtMin($day['minutes']) }} &middot; kerja {{ $fmtMin($day['work_minutes']) }}</span>
            </div>
            @if($day['map'])
                <img class="map" src="{{ $day['map'] }}" alt="Peta rute">
                <div class="legend">Hijau = mulai kerja &middot; Biru = kunjungan &middot; Oranye = di luar lokasi &middot; Abu = selesai kerja. Huruf pada peta = kolom Titik di tabel.</div>
            @endif
        </div>

        <table class="data">
            <thead>
                <tr>
                    <th class="c" style="width:26px">Titik</th>
                    <th>Customer</th>
                    <th style="width:78px">Tujuan</th>
                    <th class="c" style="width:34px">Masuk</th>
                    <th class="c" style="width:34px">Keluar</th>
                    <th class="c" style="width:42px">Durasi</th>
                    <th style="width:84px">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($day['visits'] as $v)
                    <tr class="{{ $loop->even ? 'alt' : '' }}">
                        <td class="c"><span class="pin {{ $v->is_off_location ? 'off' : '' }}">{{ $day['labels'][$v->id] ?? $loop->iteration }}</span></td>
                        <td>
                            <b>{{ $v->place_label }}</b>
                            @if($addr = $v->place()['address'])<br><span class="muted">{{ \Illuminate\Support\Str::limit($addr, 90) }}</span>@endif
                            @if($v->notes)<br><span class="muted">Catatan: {{ \Illuminate\Support\Str::limit($v->notes, 90) }}</span>@endif
                        </td>
                        <td>{{ $v->purpose_label }}</td>
                        <td class="c nowrap">{{ $v->check_in_at?->format('H:i') ?? '-' }}</td>
                        <td class="c nowrap">{{ $v->check_out_at?->format('H:i') ?? '-' }}</td>
                        <td class="c nowrap">{{ $v->duration_minutes !== null && ! $v->wasForceClosed() ? $fmtMin($v->duration_minutes) : '-' }}</td>
                        <td>
                            @if($v->status === 'ongoing')<span class="badge b-amber">Berjalan</span>
                            @else<span class="badge b-green">Selesai</span>@endif
                            @if($v->close_label)<br><span class="badge b-red">{{ $v->close_label }}</span>@endif
                            @if($v->is_off_location)<br><span class="badge b-amber">Di luar lokasi</span>@endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <p style="text-align:center; color:#64748b; padding:30px 0">Tidak ada kunjungan pada periode ini.</p>
    @endforelse

    <div class="note">
        Titik pada peta = lokasi check-in kunjungan. Garis = rute jalan (OSRM) antar titik, garis lurus bila rute jalan tidak tersedia.
        Durasi kunjungan yang ditutup paksa (lupa check-out) tidak dihitung.
        @if(!empty($data['map_error']))
            <br><b>Peta tidak dibuat:</b> {{ $data['map_error'] }}.
        @endif
        @if($data['maps_skipped'])
            <br><b>{{ $data['maps_skipped'] }} hari tanpa gambar peta</b> (batas jumlah/waktu pembuatan PDF). Persempit periode untuk peta lengkap.
        @endif
    </div>
@endsection
