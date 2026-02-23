<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; color: #333; line-height: 1.6;">
    <h2>Rappel - Facture N° {{ $invoice->invoice_number }}</h2>

    <p>Bonjour {{ $invoice->customer?->invoice_name }},</p>

    <p>Nous vous rappelons que la facture N° <strong>{{ $invoice->invoice_number }}</strong>
    d'un montant de <strong>{{ number_format($invoice->total_with_discount ?? $invoice->total ?? 0, 2, ',', '.') }} €</strong>
    est arrivée à échéance le <strong>{{ $invoice->term?->format('d/m/Y') }}</strong>.</p>

    <p>Type de rappel : <strong>{{ \App\Models\Reminder::TYPE_LABELS[$reminder->type] ?? '' }}</strong></p>

    @if($reminder->cost > 0)
    <p style="color: #dc2626;"><strong>Des frais de rappel de {{ number_format($reminder->cost, 2, ',', '.') }} € ont été ajoutés à votre facture.</strong></p>
    @endif

    @if($invoice->reference_paiement)
    <p>Communication structurée : <strong>{{ $invoice->reference_paiement }}</strong></p>
    @endif

    <p>Nous vous prions de bien vouloir régulariser cette situation dans les plus brefs délais.</p>

    <p>Cordialement,<br>Time is Money bvba</p>
</body>
</html>
