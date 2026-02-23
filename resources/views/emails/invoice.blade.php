<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; color: #333; line-height: 1.6;">
    <h2>Facture N° {{ $invoice->invoice_number }}</h2>

    <p>Bonjour {{ $invoice->customer?->invoice_name }},</p>

    <p>Veuillez trouver ci-joint votre facture N° <strong>{{ $invoice->invoice_number }}</strong>
    d'un montant de <strong>{{ number_format($invoice->total_with_discount ?? $invoice->total ?? 0, 2, ',', '.') }} €</strong>.</p>

    <p>Date d'échéance : <strong>{{ $invoice->term?->format('d/m/Y') }}</strong></p>

    @if($invoice->reference_paiement)
    <p>Communication structurée : <strong>{{ $invoice->reference_paiement }}</strong></p>
    @endif

    <p>Cordialement,<br>Time is Money bvba</p>
</body>
</html>
