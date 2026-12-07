<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <title>{{ $documentTitle }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: "Inter", "Helvetica Neue", Arial, sans-serif;
            color: #111827;
            font-size: 10.5pt;
            line-height: 1.45;
            margin: 0;
            padding: 28px 36px 40px;
        }
        h1 { font-size: 18pt; margin: 0 0 4px; color: #111827; }
        h2 { font-size: 11pt; margin: 20px 0 8px; border-bottom: 1px solid #e5e7eb; padding-bottom: 4px; }
        .header { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 28px; }
        .sender { font-size: 8pt; color: #6b7280; border-bottom: 1px solid #d1d5db; padding-bottom: 4px; margin-bottom: 8px; }
        .recipient { min-height: 90px; }
        .meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 24px; margin: 16px 0 24px; }
        .meta-item .label { font-size: 8pt; text-transform: uppercase; letter-spacing: 0.04em; color: #6b7280; }
        .meta-item .value { font-weight: 600; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.items th, table.items td { border: 1px solid #e5e7eb; padding: 6px 8px; text-align: left; font-size: 9.5pt; }
        table.items th { background: #f3f4f6; }
        table.items td.num, table.items th.num { text-align: right; white-space: nowrap; }
        .totals { margin-top: 16px; margin-left: auto; width: 280px; }
        .totals table { width: 100%; border-collapse: collapse; }
        .totals td { padding: 4px 8px; font-size: 9.5pt; }
        .totals td:last-child { text-align: right; font-weight: 600; }
        .totals tr.grand td { border-top: 2px solid #111827; font-size: 11pt; padding-top: 8px; }
        .footer {
            margin-top: 32px;
            padding-top: 12px;
            border-top: 1px solid #e5e7eb;
            font-size: 8.5pt;
            color: #6b7280;
            white-space: pre-line;
        }
        .kleinunternehmer-hint {
            margin-top: 12px;
            padding: 8px 10px;
            border: 1px solid #fcd34d;
            background: #fffbeb;
            font-size: 9pt;
        }
        .vehicle-line { color: #374151; font-size: 9.5pt; margin-top: 4px; }
    </style>
</head>
<body>
    @yield('content')
</body>
</html>
