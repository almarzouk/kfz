<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <title>Mitarbeiter-Badge</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: "Inter", "Helvetica Neue", Arial, sans-serif;
            margin: 0;
            padding: 24px;
            color: #111827;
        }
        .badge {
            width: 320px;
            border: 2px solid #e5e7eb;
            border-radius: 16px;
            padding: 24px;
            text-align: center;
            margin: 0 auto;
        }
        .company {
            font-size: 10pt;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #6b7280;
            margin-bottom: 8px;
        }
        h1 {
            margin: 0 0 4px;
            font-size: 20pt;
            color: #4c4ee0;
        }
        .role {
            font-size: 11pt;
            color: #6b7280;
            margin-bottom: 20px;
        }
        .qr {
            width: 220px;
            height: 220px;
            margin: 0 auto 16px;
            display: block;
        }
        .token {
            font-family: monospace;
            font-size: 9pt;
            color: #9ca3af;
        }
    </style>
</head>
<body>
    <div class="badge">
        <div class="company">{{ config('app.name') }}</div>
        <h1>{{ $employee->displayName() }}</h1>
        <div class="role">Mitarbeiter-Badge</div>
        <img class="qr" src="{{ $qrImageUrl }}" alt="QR Code">
        <div class="token">{{ $employee->badge_token }}</div>
    </div>
</body>
</html>
