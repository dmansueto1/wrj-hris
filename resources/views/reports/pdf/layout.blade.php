{{-- Shared PDF report layout (T-18): company, report title, filters used and generated date/time (Manila). Page numbers are added by App\Support\ReportPdf. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 28px 32px 48px 32px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #1f2937; }
        .header { border-bottom: 2px solid #0b2545; padding-bottom: 8px; margin-bottom: 12px; }
        .company { font-size: 14px; font-weight: bold; color: #0b2545; }
        .title { font-size: 12px; font-weight: bold; margin-top: 2px; }
        .meta { color: #4b5563; margin-top: 3px; }
        h2 { font-size: 11px; color: #0b2545; margin: 16px 0 6px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #e8eef7; text-align: left; padding: 4px 5px; font-weight: bold; border-bottom: 1px solid #9ca3af; }
        td { padding: 3px 5px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .muted { color: #6b7280; }
        tr.subtotal td { font-weight: bold; background: #f5f7fa; }
        tr.total td { font-weight: bold; border-top: 2px solid #0b2545; border-bottom: none; font-size: 10px; }
        .footer { position: fixed; bottom: -32px; left: 0; color: #6b7280; font-size: 8px; }
    </style>
</head>
<body>
    <div class="footer">{{ \App\Services\ReportService::COMPANY_NAME }} · {{ $title }}</div>

    <div class="header">
        <div class="company">{{ \App\Services\ReportService::COMPANY_NAME }}</div>
        <div class="title">{{ $title }}</div>
        <div class="meta">{{ implode(' · ', $report['filters']) }}</div>
        <div class="meta">{{ __('Generated :date', ['date' => $report['generated_at']->format('M j, Y g:i A')]) }}</div>
    </div>

    @yield('content')
</body>
</html>
