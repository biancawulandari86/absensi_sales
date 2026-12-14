@extends('pdf.layouts.report')

@php
    $hadir = $attendances->filter(fn ($a) => $a->check_in)->count();
    $izinCount = $attendances->filter(fn ($a) => isset($leaveMap[$a->user_id][$a->date->toDateString()]))->count();
@endphp

@section('title', 'Laporan Absensi')
@section('subtitle')
    {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') }} &ndash; {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y') }}
@endsection

@section('content')
    <table class="kpi">
        <tr>
            <td><div class="lbl">Total catatan</div><div class="val">{{ $attendances->count() }}</div></td>
            <td><div class="lbl">Hadir</div><div class="val">{{ $hadir }}</div></td>
            <td><div class="lbl">Karyawan</div><div class="val">{{ $attendances->pluck('user_id')->unique()->count() }}</div></td>
            <td class="warn"><div class="lbl">Izin</div><div class="val">{{ $izinCount }}</div></td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:58px">Tanggal</th>
                <th>Karyawan</th>
                <th class="c" style="width:50px">Mulai</th>
                <th class="c" style="width:50px">Selesai</th>
                <th style="width:110px">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($attendances as $attendance)
                @php $izin = $leaveMap[$attendance->user_id][$attendance->date->toDateString()] ?? null; @endphp
                <tr class="{{ $loop->even ? 'alt' : '' }}">
                    <td class="nowrap">{{ \Carbon\Carbon::parse($attendance->date)->format('d/m/Y') }}</td>
                    <td><b>{{ $attendance->user->name }}</b>@if($attendance->user->employee_id)<br><span class="muted">{{ $attendance->user->employee_id }}</span>@endif</td>
                    <td class="c">{{ $attendance->check_in ? \Carbon\Carbon::parse($attendance->check_in)->format('H:i') : '-' }}</td>
                    <td class="c">{{ $attendance->check_out ? \Carbon\Carbon::parse($attendance->check_out)->format('H:i') : '-' }}</td>
                    <td>
                        @if($attendance->check_in)<span class="badge b-green">Hadir</span>@endif
                        @if($izin)<span class="badge b-amber">Izin: {{ $izin->typeLabel() }}</span>@endif
                        @if(!$attendance->check_in && !$izin)-@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="c" style="padding:22px; color:#64748b">Tidak ada data absensi pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
