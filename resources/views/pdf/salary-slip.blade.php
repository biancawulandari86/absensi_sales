<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Slip Gaji - {{ $payroll->period }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.6;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
        }
        .company-name {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .company-address {
            font-size: 11px;
            color: #666;
        }
        .title {
            font-size: 16px;
            font-weight: bold;
            text-align: center;
            margin: 20px 0;
        }
        .info-table {
            width: 100%;
            margin-bottom: 20px;
        }
        .info-table td {
            padding: 5px 0;
        }
        .info-table td:first-child {
            width: 150px;
            font-weight: bold;
        }
        .salary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .salary-table th,
        .salary-table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        .salary-table th {
            background-color: #f5f5f5;
            font-weight: bold;
        }
        .salary-table td.amount {
            text-align: right;
        }
        .total-row {
            font-weight: bold;
            background-color: #f9f9f9;
        }
        .footer {
            margin-top: 50px;
            text-align: right;
        }
        .signature {
            margin-top: 80px;
            border-top: 1px solid #333;
            width: 200px;
            display: inline-block;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="company-name">{{ $company_name }}</div>
        <div class="company-address">{{ $company_address }}</div>
    </div>

    <div class="title">SLIP GAJI</div>

    <table class="info-table">
        <tr>
            <td>Nama Karyawan</td>
            <td>: {{ $user->name }}</td>
        </tr>
        <tr>
            <td>NIK</td>
            <td>: {{ $user->employee_id }}</td>
        </tr>
        <tr>
            <td>Jabatan</td>
            <td>: {{ $user->position }}</td>
        </tr>
        <tr>
            <td>Periode</td>
            <td>: {{ $payroll->getFormattedPeriod() }} ({{ $payroll->getRangeLabel() }})</td>
        </tr>
    </table>

    <table class="salary-table">
        <thead>
            <tr>
                <th>Keterangan</th>
                <th style="width: 150px;">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Gaji Pokok</td>
                <td class="amount">{{ $payroll->getFormattedBaseSalary() }}</td>
            </tr>
            <tr>
                <td>Hari Masuk ({{ $payroll->attendance_days }}/{{ $payroll->total_work_days }} hari)</td>
                <td class="amount">-</td>
            </tr>
            @foreach($payroll->operational_items ?? [] as $item)
            <tr>
                <td>{{ $item['name'] }} ({{ $payroll->operationalFormula($item) }})</td>
                <td class="amount">Rp {{ number_format($item['total'], 0, ',', '.') }}</td>
            </tr>
            @endforeach
            <tr>
                <td>Total Operasional</td>
                <td class="amount">Rp {{ number_format($payroll->operational_allowance, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Bonus</td>
                <td class="amount">Rp {{ number_format($payroll->bonus, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td colspan="2" style="background-color: #f5f5f5; font-weight: bold;">Potongan</td>
            </tr>
            <tr>
                <td>Potongan Absen ({{ $payroll->absent_days }} hari)</td>
                <td class="amount">Rp {{ number_format($payroll->leave_deduction, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>BPJS Kesehatan</td>
                <td class="amount">Rp {{ number_format($payroll->bpjs_kesehatan, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>BPJS Ketenagakerjaan</td>
                <td class="amount">Rp {{ number_format($payroll->bpjs_ketenagakerjaan, 0, ',', '.') }}</td>
            </tr>
            <tr class="total-row">
                <td>TOTAL GAJI</td>
                <td class="amount">{{ $payroll->getFormattedTotalSalary() }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        <p>{{ now()->translatedFormat('d F Y') }}</p>
        <p>Hormat kami,</p>
        <div class="signature">
            <p>HRD</p>
        </div>
    </div>
</body>
</html>
