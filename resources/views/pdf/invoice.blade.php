<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Facture {{ $invoice->invoice_number }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #333; }
        .header { display: flex; justify-content: space-between; margin-bottom: 30px; }
        .company-info { font-size: 10px; line-height: 1.6; }
        .invoice-title { font-size: 24px; font-weight: bold; color: #2563eb; margin-bottom: 5px; }
        .invoice-meta { font-size: 11px; }
        .invoice-meta td { padding: 2px 8px; }
        .customer-box { background: #f8fafc; border: 1px solid #e2e8f0; padding: 15px; margin-bottom: 20px; }
        .customer-box h3 { font-size: 12px; color: #64748b; margin-bottom: 5px; }
        table.lines { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table.lines th { background: #2563eb; color: white; padding: 8px 10px; text-align: left; font-size: 10px; }
        table.lines td { padding: 8px 10px; border-bottom: 1px solid #e2e8f0; }
        table.lines tr:nth-child(even) { background: #f8fafc; }
        .text-right { text-align: right; }
        .totals { width: 300px; margin-left: auto; }
        .totals td { padding: 5px 10px; }
        .totals .total-row { font-weight: bold; font-size: 14px; border-top: 2px solid #2563eb; }
        .communication { background: #eff6ff; border: 1px solid #bfdbfe; padding: 10px; margin-top: 20px; text-align: center; font-size: 14px; font-weight: bold; }
        .reminders { margin-top: 15px; font-size: 10px; color: #ef4444; }
        .footer { margin-top: 40px; text-align: center; font-size: 9px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 10px; }
    </style>
</head>
<body>
    <table width="100%" style="margin-bottom: 30px;">
        <tr>
            <td width="60%">
                <div class="company-info">
                    <strong>Time is Money bvba</strong><br>
                    info@timeismoney.be
                </div>
            </td>
            <td width="40%" style="text-align: right;">
                <div class="invoice-title">FACTURE</div>
                <table class="invoice-meta" style="margin-left: auto;">
                    <tr><td><strong>N°</strong></td><td>{{ $invoice->invoice_number }}</td></tr>
                    <tr><td><strong>Date</strong></td><td>{{ $invoice->created?->format('d/m/Y') }}</td></tr>
                    <tr><td><strong>Échéance</strong></td><td>{{ $invoice->term?->format('d/m/Y') }}</td></tr>
                    @if($invoice->reference)
                    <tr><td><strong>Réf.</strong></td><td>{{ $invoice->reference }}</td></tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>

    <div class="customer-box">
        <h3>FACTURER À</h3>
        <strong>{{ $invoice->customer?->invoice_name }}</strong><br>
        @if($invoice->customer?->vat)
            TVA: {{ $invoice->customer->vat }}<br>
        @endif
        @if($invoice->customer?->adress1){{ $invoice->customer->adress1 }}<br>@endif
        @if($invoice->customer?->adress2){{ $invoice->customer->adress2 }}<br>@endif
        @if($invoice->customer?->adress3){{ $invoice->customer->adress3 }}<br>@endif
        {{ $invoice->customer?->zip }} {{ $invoice->customer?->city }}
        @if($invoice->customer?->country) - {{ $invoice->customer->country }}@endif
    </div>

    <table class="lines">
        <thead>
            <tr>
                <th style="width: 50%;">Description</th>
                <th class="text-right">Prix unit.</th>
                <th class="text-right">Qté</th>
                <th class="text-right">TVA</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->lines as $line)
            <tr>
                <td>{{ $line->name }}</td>
                <td class="text-right">{{ number_format($line->price, 2, ',', '.') }} €</td>
                <td class="text-right">{{ $line->quantity }}</td>
                <td class="text-right">{{ number_format($line->tax_rate * 100, 0) }}%</td>
                <td class="text-right">{{ number_format($line->total_price, 2, ',', '.') }} €</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Sous-total</td>
            <td class="text-right">{{ number_format($invoice->total ?? 0, 2, ',', '.') }} €</td>
        </tr>
        @if($invoice->discount > 0)
        <tr>
            <td>Réduction ({{ $invoice->discount }} {{ $invoice->discount_type }})</td>
            <td class="text-right">
                @if($invoice->discount_type === '€')
                    -{{ number_format($invoice->discount, 2, ',', '.') }} €
                @else
                    -{{ number_format(($invoice->total ?? 0) * $invoice->discount / 100, 2, ',', '.') }} €
                @endif
            </td>
        </tr>
        @endif
        @php
            $vatRates = $invoice->lines->pluck('tax_rate')->unique()->filter(fn($r) => $r > 0);
        @endphp
        @foreach($vatRates as $rate)
        <tr>
            <td>TVA {{ number_format($rate * 100, 0) }}%</td>
            <td class="text-right">{{ number_format($invoice->getTotalVat($rate) - $invoice->getTotalWithoutVat($rate), 2, ',', '.') }} €</td>
        </tr>
        @endforeach
        <tr class="total-row">
            <td>TOTAL</td>
            <td class="text-right">{{ number_format($invoice->total_with_discount ?? $invoice->total ?? 0, 2, ',', '.') }} €</td>
        </tr>
    </table>

    @if($invoice->reference_paiement)
    <div class="communication">
        Communication structurée : {{ $invoice->reference_paiement }}
    </div>
    @endif

    @if($invoice->reminders->count() > 0)
    <div class="reminders">
        <strong>Rappels envoyés :</strong>
        @foreach($invoice->reminders as $reminder)
            {{ $reminder->created?->format('d/m/Y') }} ({{ \App\Models\Reminder::TYPE_LABELS[$reminder->type] ?? '' }})@if(!$loop->last), @endif
        @endforeach
    </div>
    @endif

    <div class="footer">
        Time is Money bvba - info@timeismoney.be
    </div>
</body>
</html>
