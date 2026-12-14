@extends('pdf.layouts.report')

@php
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $titles = ['gaji' => 'Slip Gaji Bulanan', 'operasional' => 'Slip Biaya Operasional', 'bonus' => 'Slip Bonus'];
@endphp

@section('no_band', '1')
@section('title', 'Slip Gaji - ' . $payroll->period)

@section('content')
    @foreach($slips as $i => $type)
        <div class="{{ $i > 0 ? 'page-break' : '' }}">
            @include('pdf.partials.band', [
                'brand' => $company_name,
                'title' => $titles[$type],
                'subtitle' => e($company_address),
                'printed' => now()->translatedFormat('d F Y'),
            ])

            <table class="kv">
                <tr><td class="k">Nama Karyawan</td><td>: {{ $user->name }}</td></tr>
                <tr><td class="k">NIK</td><td>: {{ $user->employee_id }}</td></tr>
                <tr><td class="k">Periode</td><td>: {{ $payroll->getFormattedPeriod() }} ({{ $payroll->getRangeLabel() }})</td></tr>
            </table>

            <table class="data">
                <thead>
                    <tr><th>Keterangan</th><th class="r" style="width:150px">Jumlah</th></tr>
                </thead>
                <tbody>
                    @if($type === 'gaji')
                        <tr><td>Gaji Pokok</td><td class="r">{{ $rp($payroll->base_salary) }}</td></tr>
                        <tr class="alt"><td>Hari Masuk ({{ $payroll->attendance_days }}/{{ $payroll->total_work_days }} hari)</td><td class="r">-</td></tr>
                        <tr class="group"><td colspan="2">Potongan</td></tr>
                        <tr><td>Potongan Absen ({{ $payroll->absent_days }} hari)</td><td class="r">{{ $rp($payroll->leave_deduction) }}</td></tr>
                        <tr class="alt"><td>BPJS Kesehatan</td><td class="r">{{ $rp($payroll->bpjs_kesehatan) }}</td></tr>
                        <tr><td>BPJS Ketenagakerjaan</td><td class="r">{{ $rp($payroll->bpjs_ketenagakerjaan) }}</td></tr>
                        <tr class="alt"><td>PPh 21</td><td class="r">{{ $rp($payroll->pph21) }}</td></tr>
                        <tr class="total"><td>TOTAL GAJI BULANAN</td><td class="r">{{ $rp($payroll->slipTotal('gaji')) }}</td></tr>
                    @elseif($type === 'operasional')
                        <tr><td>Hari Masuk ({{ $payroll->attendance_days }}/{{ $payroll->total_work_days }} hari)</td><td class="r">-</td></tr>
                        @forelse($payroll->operational_items ?? [] as $item)
                            <tr class="{{ $loop->odd ? 'alt' : '' }}"><td>{{ $item['name'] }} ({{ $payroll->operationalFormula($item) }})</td><td class="r">{{ $rp($item['total']) }}</td></tr>
                        @empty
                            <tr class="alt"><td>Tidak ada biaya operasional</td><td class="r">-</td></tr>
                        @endforelse
                        <tr class="total"><td>TOTAL OPERASIONAL</td><td class="r">{{ $rp($payroll->slipTotal('operasional')) }}</td></tr>
                    @else
                        <tr><td>Bonus</td><td class="r">{{ $rp($payroll->bonus) }}</td></tr>
                        <tr class="total"><td>TOTAL BONUS</td><td class="r">{{ $rp($payroll->slipTotal('bonus')) }}</td></tr>
                    @endif
                </tbody>
            </table>

            <div class="sign">
                {{ now()->translatedFormat('d F Y') }}<br>Hormat kami,<br>
                <span class="line">HRD</span>
            </div>
        </div>
    @endforeach
@endsection
