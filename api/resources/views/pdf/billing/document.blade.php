@extends('pdf.billing.layout')

@php
    $customer = $customerSnapshot ?? [];
    $vehicle = $vehicleSnapshot ?? [];
    $totals = is_array($document->totals) ? $document->totals : [];
    $isKleinunternehmer = (bool) ($totals['kleinunternehmer'] ?? $company->is_kleinunternehmer ?? false);
    $customerName = $customer['company_name']
        ?? trim(implode(' ', array_filter([$customer['first_name'] ?? null, $customer['last_name'] ?? null])));
    $address = is_array($customer['address'] ?? null) ? $customer['address'] : [];
    $companyAddress = is_array($company->address) ? $company->address : [];
    $formatMoney = fn (int $cents): string => number_format($cents / 100, 2, ',', '.').' €';
@endphp

@section('content')
    <div class="header">
        <div>
            <div class="sender">
                {{ $company->legal_name ?? $company->name }}
                @if(!empty($companyAddress['street'])) · {{ $companyAddress['street'] }} @endif
                @if(!empty($companyAddress['postal_code']) || !empty($companyAddress['city']))
                    · {{ trim(($companyAddress['postal_code'] ?? '').' '.($companyAddress['city'] ?? '')) }}
                @endif
            </div>
            <div class="recipient">
                <strong>{{ $customerName ?: 'Kunde' }}</strong><br>
                @if(!empty($address['street'])){{ $address['street'] }}<br>@endif
                @if(!empty($address['postal_code']) || !empty($address['city']))
                    {{ trim(($address['postal_code'] ?? '').' '.($address['city'] ?? '')) }}<br>
                @endif
                @if(!empty($customer['email'])){{ $customer['email'] }}@endif
            </div>
        </div>
        <div>
            <h1>{{ $documentTitle }}</h1>
            @if((int) $document->dunning_level > 0)
                <div><strong>Mahnstufe:</strong> {{ $document->dunning_level }}</div>
            @endif
            @if((int) $document->dunning_fee_cents > 0)
                <div><strong>Mahngebühr:</strong> {{ number_format($document->dunning_fee_cents / 100, 2, ',', '.') }} €</div>
            @endif
            @if($document->number)
                <div><strong>Nr.:</strong> {{ $document->number }}</div>
            @else
                <div><strong>Entwurf</strong></div>
            @endif
            <div class="meta-grid">
                <div class="meta-item">
                    <div class="label">Rechnungsdatum</div>
                    <div class="value">{{ optional($document->issue_date)->format('d.m.Y') ?? '—' }}</div>
                </div>
                <div class="meta-item">
                    <div class="label">Leistungsdatum</div>
                    <div class="value">{{ optional($document->service_date)->format('d.m.Y') ?? '—' }}</div>
                </div>
                @if($document->due_date)
                    <div class="meta-item">
                        <div class="label">Fällig am</div>
                        <div class="value">{{ $document->due_date->format('d.m.Y') }}</div>
                    </div>
                @endif
                @if($document->valid_until)
                    <div class="meta-item">
                        <div class="label">Gültig bis</div>
                        <div class="value">{{ $document->valid_until->format('d.m.Y') }}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if(!empty($vehicle['plate']))
        <p class="vehicle-line">
            <strong>Fahrzeug:</strong>
            {{ $vehicle['plate'] }}
            @if(!empty($vehicle['brand']) || !empty($vehicle['model']))
                · {{ trim(($vehicle['brand'] ?? '').' '.($vehicle['model'] ?? '')) }}
            @endif
            @if(!empty($vehicle['vin'])) · FIN {{ $vehicle['vin'] }} @endif
            @if(!empty($vehicle['mileage_km'])) · {{ number_format((int) $vehicle['mileage_km'], 0, ',', '.') }} km @endif
        </p>
    @endif

    <h2>Positionen</h2>
    <table class="items">
        <thead>
            <tr>
                <th>Pos.</th>
                <th>Bezeichnung</th>
                <th class="num">Menge</th>
                <th class="num">Einzelpreis</th>
                @unless($isKleinunternehmer)
                    <th class="num">USt %</th>
                @endunless
                <th class="num">Netto</th>
            </tr>
        </thead>
        <tbody>
            @foreach($document->items as $item)
                @if($item->type === 'text')
                    <tr>
                        <td>{{ $item->position }}</td>
                        <td colspan="{{ $isKleinunternehmer ? 4 : 5 }}"><em>{{ $item->title }}</em></td>
                    </tr>
                @else
                    @php
                        $qty = (float) $item->qty;
                        $discountFactor = 1 - ((float) $item->discount_percent / 100);
                        $lineNet = (int) round($qty * $item->unit_price_cents * $discountFactor);
                    @endphp
                    <tr>
                        <td>{{ $item->position }}</td>
                        <td>
                            {{ $item->title }}
                            @if($item->description)<br><small>{{ $item->description }}</small>@endif
                        </td>
                        <td class="num">{{ number_format($qty, 2, ',', '.') }} {{ $item->unit }}</td>
                        <td class="num">{{ $formatMoney((int) $item->unit_price_cents) }}</td>
                        @unless($isKleinunternehmer)
                            <td class="num">{{ number_format((float) $item->vat_rate, 2, ',', '.') }}</td>
                        @endunless
                        <td class="num">{{ $formatMoney($lineNet) }}</td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <table>
            <tr>
                <td>Netto</td>
                <td>{{ $formatMoney((int) ($totals['net_cents'] ?? 0)) }}</td>
            </tr>
            @unless($isKleinunternehmer)
                @foreach(($totals['vat_breakdown'] ?? []) as $vatLine)
                    <tr>
                        <td>USt {{ number_format((float) ($vatLine['rate'] ?? 0), 2, ',', '.') }} %</td>
                        <td>{{ $formatMoney((int) ($vatLine['vat_cents'] ?? 0)) }}</td>
                    </tr>
                @endforeach
            @endunless
            <tr class="grand">
                <td>Gesamtbetrag</td>
                <td>{{ $formatMoney((int) ($totals['gross_cents'] ?? 0)) }}</td>
            </tr>
        </table>
    </div>

    @if($isKleinunternehmer)
        <div class="kleinunternehmer-hint">
            {{ $totals['kleinunternehmer_hint'] ?? 'Gemäß § 19 UStG wird keine Umsatzsteuer berechnet.' }}
        </div>
    @endif

    @if(filled($document->payment_terms))
        <p><strong>Zahlungsbedingungen:</strong> {{ $document->payment_terms }}</p>
    @endif

    <div class="footer">
        {{ $company->legal_name ?? $company->name }}
        @if($company->tax_number) · Steuernummer {{ $company->tax_number }} @endif
        @if($company->vat_id) · USt-IdNr. {{ $company->vat_id }} @endif
        @if($company->phone) · {{ $company->phone }} @endif
        @if($company->email) · {{ $company->email }} @endif
        @if(filled($document->footer_text))

{{ $document->footer_text }}
        @endif
    </div>
@endsection
