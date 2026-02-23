<?php

namespace App\Services;

use App\Models\Erase;
use App\Models\Invoice;

class InvoiceNumberService
{
    public function getNextNumber(): int
    {
        // Try to reuse a deleted number first
        $erased = Erase::where('type', Erase::TYPE_INVOICE)->orderBy('number')->first();

        if ($erased) {
            $number = $erased->number;
            $erased->delete();

            return $number;
        }

        // Get last number for current year
        $yearPrefix = date('y');
        $lastInvoice = Invoice::where('invoice_number', 'like', $yearPrefix . '%')
            ->orderByDesc('invoice_number')
            ->first();

        if ($lastInvoice) {
            return $lastInvoice->invoice_number + 1;
        }

        // First invoice of the year: YY000001
        return (int) ($yearPrefix . sprintf('%06d', 1));
    }

    public function generateStructuredCommunication(int $invoiceNumber): string
    {
        $base = (float) sprintf('%010d', $invoiceNumber);
        $control = $base - floor($base / 97) * 97;

        if ($control == 0) {
            $control = 97;
        }

        $baseStr = sprintf('%010d', (int) $base);
        $controlStr = sprintf('%02d', (int) $control);

        $com = $baseStr . $controlStr;

        return '+++' . substr($com, 0, 3) . '/' . substr($com, 3, 4) . '/' . substr($com, 7, 5) . '+++';
    }
}
