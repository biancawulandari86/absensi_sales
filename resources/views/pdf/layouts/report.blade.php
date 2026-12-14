<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>@yield('title', 'Laporan')</title>
    {{-- Layout PDF induk. Gaya ikut design.md (aksen #4a90e2 -> #6366f1). Dompdf: tanpa flex/grid/blur, pakai tabel + warna solid. Font DejaVu Sans (bawaan Dompdf, dukung unicode). --}}
    <style>
        @page { margin: 34px 36px 52px 36px; }
        * { font-family: 'DejaVu Sans', sans-serif; }
        body { font-size: 8.5px; color: #1e293b; margin: 0; }

        /* Header halaman */
        table.band { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.band td { background: #4a90e2; color: #fff; padding: 12px 16px; border-bottom: 4px solid #6366f1; }
        .band .brand { font-size: 7.5px; letter-spacing: 1.5px; text-transform: uppercase; color: #dbeafe; }
        .band .title { font-size: 15px; font-weight: bold; margin-top: 2px; }
        .band .sub { font-size: 8.5px; color: #e0ecfb; margin-top: 3px; }
        .band td.printed { text-align: right; vertical-align: bottom; width: 150px; font-size: 7.5px; color: #dbeafe; }

        /* Kartu ringkasan (KPI) */
        table.kpi { width: 100%; border-collapse: separate; border-spacing: 5px 0; margin: 0 -5px 12px -5px; }
        table.kpi td { background: #f1f6fd; border: 1px solid #d3e3f8; border-top: 3px solid #4a90e2; padding: 7px 8px; text-align: center; }
        table.kpi td.warn { border-top-color: #f59e0b; background: #fffaf0; border-color: #fbe7bd; }
        .kpi .lbl { font-size: 7px; color: #64748b; text-transform: uppercase; letter-spacing: .5px; }
        .kpi .val { font-size: 14px; font-weight: bold; color: #1d4ed8; margin-top: 2px; }
        .kpi .warn .val { color: #b45309; }

        /* Judul seksi */
        .section { margin: 14px 0 6px 0; padding: 5px 10px; background: #eef2ff; border-left: 4px solid #6366f1; color: #3730a3; font-size: 9.5px; font-weight: bold; }
        .section .meta { float: right; font-weight: normal; color: #6366f1; font-size: 8px; }

        /* Tabel data: header ikut design.md, isi pakai DejaVu */
        table.data { width: 100%; border-collapse: collapse; }
        table.data thead { display: table-header-group; }
        table.data th { background: #4a90e2; color: #fff; font-size: 7.5px; text-transform: uppercase; letter-spacing: .4px; text-align: left; padding: 6px 6px; border-bottom: 3px solid #6366f1; }
        table.data td { padding: 5px 6px; border-bottom: 1px solid #e2e8f0; vertical-align: top; font-size: 8px; }
        table.data tr { page-break-inside: avoid; }
        table.data tbody tr.alt td { background: #f6f9fe; }
        table.data tfoot td { font-weight: bold; background: #eef2ff; border-top: 2px solid #6366f1; color: #3730a3; }
        .c { text-align: center; } .nowrap { white-space: nowrap; }
        .muted { color: #64748b; font-size: 7px; }

        /* Badge */
        .badge { display: inline-block; white-space: nowrap; padding: 1px 6px; border-radius: 8px; font-size: 7px; font-weight: bold; border: 1px solid transparent; }
        .b-green { background: #d1fae5; color: #047857; border-color: #6ee7b7; }
        .b-amber { background: #fef3c7; color: #b45309; border-color: #fcd34d; }
        .b-red { background: #fee2e2; color: #b91c1c; border-color: #fca5a5; }
        .b-blue { background: #dbeafe; color: #1d4ed8; border-color: #93c5fd; }
        .pin { display: inline-block; width: 16px; padding: 2px 0; text-align: center; border-radius: 9px; background: #4a90e2; color: #fff; font-weight: bold; font-size: 7.5px; }
        .pin.off { background: #f59e0b; }

        .map { width: 100%; border: 1px solid #cbd5e1; margin-bottom: 6px; }
        .legend { font-size: 7px; color: #64748b; margin-bottom: 6px; }
        .note { margin-top: 12px; font-size: 7px; color: #64748b; line-height: 1.5; }
        .keep { page-break-inside: avoid; }
        .r { text-align: right; }
        table.data th.r, table.data td.r { text-align: right; }
        table.data th.c, table.data td.c { text-align: center; }
        .red { color: #b91c1c; } .amber { color: #a16207; } .info { color: #475569; }
        .flag { color: #b91c1c; font-size: 7px; }

        /* Info 2 kolom (slip, identitas) */
        table.kv { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.kv td { padding: 3px 0; font-size: 9px; }
        table.kv td.k { width: 110px; color: #64748b; font-weight: bold; }
        table.data tr.group td { background: #eef2ff; color: #3730a3; font-weight: bold; }
        table.data tr.total td { background: #dbeafe; color: #1e3a8a; font-weight: bold; font-size: 9px; border-top: 2px solid #6366f1; }
        .sign { margin-top: 36px; text-align: right; font-size: 9px; }
        .sign .line { display: inline-block; width: 170px; margin-top: 58px; border-top: 1px solid #334155; padding-top: 3px; }
        .page-break { page-break-before: always; }
    </style>
</head>
<body>
    @hasSection('no_band')
    @else
        @include('pdf.partials.band', [
            'brand' => $__env->yieldContent('brand', config('app.name')),
            'title' => $__env->yieldContent('title', 'Laporan'),
            'subtitle' => $__env->yieldContent('subtitle'),
            'printed' => now()->translatedFormat('d F Y H:i'),
        ])
    @endif

    @yield('content')
</body>
</html>
