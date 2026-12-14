@extends('pdf.layouts.report')

@php
    $count = fn ($s) => $leaves->where('status', $s)->count();
@endphp

@section('title', 'Laporan Izin')
@section('subtitle')
    {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') }} &ndash; {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y') }}
@endsection

@section('content')
    <table class="kpi">
        <tr>
            <td><div class="lbl">Total pengajuan</div><div class="val">{{ $leaves->count() }}</div></td>
            <td><div class="lbl">Disetujui</div><div class="val">{{ $count('approved') }}</div></td>
            <td class="warn"><div class="lbl">Menunggu</div><div class="val">{{ $count('pending') }}</div></td>
            <td class="warn"><div class="lbl">Ditolak</div><div class="val">{{ $count('rejected') }}</div></td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:92px">Tanggal</th>
                <th>Karyawan</th>
                <th style="width:60px">Jenis</th>
                <th class="c" style="width:28px">Hari</th>
                <th>Alasan</th>
                <th style="width:58px">Status</th>
                <th style="width:60px">Approver</th>
            </tr>
        </thead>
        <tbody>
            @forelse($leaves as $leave)
                <tr class="{{ $loop->even ? 'alt' : '' }}">
                    <td class="nowrap">{{ \Carbon\Carbon::parse($leave->start_date)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($leave->end_date)->format('d/m/Y') }}</td>
                    <td><b>{{ $leave->user->name }}</b></td>
                    <td>{{ $leave->typeLabel() }}</td>
                    <td class="c">{{ $leave->days }}</td>
                    <td>{{ \Illuminate\Support\Str::limit((string) $leave->reason, 120) }}</td>
                    <td>
                        @if($leave->status === 'approved')<span class="badge b-green">Disetujui</span>
                        @elseif($leave->status === 'pending')<span class="badge b-amber">Menunggu</span>
                        @else<span class="badge b-red">Ditolak</span>@endif
                    </td>
                    <td>{{ $leave->approver ? $leave->approver->name : '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="c" style="padding:22px; color:#64748b">Tidak ada data izin pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
