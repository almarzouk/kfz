<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <title>Annahmeprotokoll</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: "Inter", "Helvetica Neue", Arial, sans-serif;
            color: #111827;
            font-size: 11pt;
            line-height: 1.45;
            margin: 0;
            padding: 32px 40px;
        }
        h1, h2, h3 { margin: 0 0 8px; }
        h1 { font-size: 20pt; color: #4c4ee0; }
        h2 { font-size: 13pt; margin-top: 24px; border-bottom: 1px solid #e5e7eb; padding-bottom: 4px; }
        .meta { color: #6b7280; font-size: 10pt; margin-bottom: 24px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .card {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 12px 14px;
            background: #fafafa;
        }
        .label { font-size: 9pt; text-transform: uppercase; letter-spacing: 0.04em; color: #6b7280; }
        .value { font-weight: 600; margin-top: 2px; }
        .damage-map {
            position: relative;
            width: 100%;
            height: 180px;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            background: linear-gradient(180deg, #f8fafc 0%, #eef2ff 100%);
            margin-top: 8px;
            overflow: hidden;
        }
        .damage-map__outline {
            position: absolute;
            inset: 24px 48px;
            border: 2px solid #94a3b8;
            border-radius: 28px 28px 12px 12px;
        }
        .damage-marker {
            position: absolute;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            border: 2px solid #fff;
            transform: translate(-50%, -50%);
            box-shadow: 0 1px 3px rgba(0,0,0,.25);
        }
        .damage-marker.minor { background: #f59e0b; }
        .damage-marker.moderate { background: #f97316; }
        .damage-marker.major { background: #ef4444; }
        .damage-list { margin-top: 10px; font-size: 10pt; }
        .damage-list li { margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #e5e7eb; padding: 6px 8px; text-align: left; font-size: 10pt; }
        th { background: #f3f4f6; }
        .footer {
            margin-top: 36px;
            padding-top: 12px;
            border-top: 1px solid #e5e7eb;
            font-size: 9pt;
            color: #6b7280;
        }
        .signature-box {
            margin-top: 16px;
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
            min-height: 72px;
            padding: 8px;
        }
    </style>
</head>
<body>
    <h1>Annahmeprotokoll</h1>
    <p class="meta">
        {{ $company->name }} · erstellt am {{ $generatedAt->timezone('Europe/Berlin')->format('d.m.Y H:i') }} Uhr
    </p>

    <div class="grid">
        <div class="card">
            <div class="label">Kunde</div>
            <div class="value">
                @if($customer->type === 'business' && $customer->company_name)
                    {{ $customer->company_name }}
                @else
                    {{ trim(implode(' ', array_filter([$customer->salutation, $customer->first_name, $customer->last_name]))) }}
                @endif
            </div>
            @if($customer->email)<div>{{ $customer->email }}</div>@endif
            @if($customer->phone)<div>{{ $customer->phone }}</div>@endif
        </div>
        <div class="card">
            <div class="label">Fahrzeug</div>
            <div class="value">{{ $vehicle->plate }}</div>
            <div>{{ trim(implode(' ', array_filter([$vehicle->brand, $vehicle->model, $vehicle->variant]))) }}</div>
            @if($vehicle->vin)<div>FIN: {{ $vehicle->vin }}</div>@endif
        </div>
    </div>

    <h2>Fahrzeugzustand bei Annahme</h2>
    <div class="grid">
        <div class="card">
            <div class="label">Kilometerstand</div>
            <div class="value">{{ number_format((int) $report->mileage_km, 0, ',', '.') }} km</div>
        </div>
        <div class="card">
            <div class="label">Tank / Ladung</div>
            <div class="value">{{ $report->fuel_level !== null ? $report->fuel_level.' %' : '—' }}</div>
        </div>
    </div>

    @if(!empty($report->warning_lights))
        <p><strong>Warnleuchten:</strong> {{ implode(', ', $report->warning_lights) }}</p>
    @endif

    @if(filled($report->wishes))
        <p><strong>Kundenwünsche:</strong> {{ $report->wishes }}</p>
    @endif

    <h2>Vorschäden</h2>
    @php
        $damages = is_array($report->damages) ? $report->damages : [];
        $damagesByView = collect($damages)->groupBy('view');
    @endphp

    @forelse($damagesByView as $view => $viewDamages)
        <p><strong>Ansicht: {{ ucfirst((string) $view) }}</strong></p>
        <div class="damage-map" data-view="{{ $view }}">
            <div class="damage-map__outline"></div>
            @foreach($viewDamages as $damage)
                <span
                    class="damage-marker {{ $damage['severity'] ?? 'minor' }}"
                    style="left: {{ $damage['x'] }}%; top: {{ $damage['y'] }}%;"
                    data-x="{{ $damage['x'] }}"
                    data-y="{{ $damage['y'] }}"
                    title="{{ $damage['type'] ?? 'Schaden' }}"
                ></span>
            @endforeach
        </div>
        <ul class="damage-list">
            @foreach($viewDamages as $damage)
                <li>
                    {{ $damage['type'] ?? 'Schaden' }}
                    ({{ $damage['severity'] ?? 'minor' }}, {{ $damage['x'] }}% / {{ $damage['y'] }}%)
                </li>
            @endforeach
        </ul>
    @empty
        <p>Keine Vorschäden dokumentiert.</p>
    @endforelse

    @if(!empty($report->checklist))
        <h2>Schnellcheck</h2>
        <table>
            <thead>
                <tr><th>Prüfpunkt</th><th>Wert</th></tr>
            </thead>
            <tbody>
                @foreach($report->checklist as $key => $value)
                    <tr>
                        <td>{{ str_replace('_', ' ', (string) $key) }}</td>
                        <td>{{ is_scalar($value) ? $value : json_encode($value) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Bestätigung</h2>
    <p>
        Der Kunde bestätigt die dokumentierten Vorschäden und erteilt den Auftrag gemäß den Werkstatt-AGB.
        @if($report->valuables_confirmed)
            Wertsachen wurden entfernt.
        @endif
    </p>
    <div class="signature-box">
        @if($report->signed_at)
            Unterschrieben am {{ $report->signed_at->timezone('Europe/Berlin')->format('d.m.Y H:i') }} Uhr
        @else
            Digitale Annahme ohne Unterschrift
        @endif
    </div>

    @if($report->workOrder)
        <p><strong>Auftrag:</strong> {{ $report->workOrder->number }}</p>
    @endif

    <div class="footer">
        {{ $company->legal_name ?? $company->name }}
        @if($company->tax_number) · St.-Nr. {{ $company->tax_number }} @endif
        @if($company->vat_id) · USt-IdNr. {{ $company->vat_id }} @endif
        @if($company->phone) · {{ $company->phone }} @endif
        @if($company->email) · {{ $company->email }} @endif
    </div>
</body>
</html>
