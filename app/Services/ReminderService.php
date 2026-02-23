<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Reminder;

class ReminderService
{
    public function createReminder(Invoice $invoice): Reminder
    {
        $type = Reminder::getNextType($invoice);
        $cost = Reminder::TYPE_COSTS[$type] ?? 0;

        $reminder = Reminder::create([
            'invoice_id' => $invoice->id,
            'created' => now(),
            'type' => $type,
        ]);

        if ($cost > 0) {
            InvoiceLine::create([
                'invoice_id' => $invoice->id,
                'name' => "Herinneringskosten ({$type}e)",
                'price' => $cost,
                'quantity' => 1,
                'tax_rate' => 0,
            ]);

            $invoice->refresh();
            $invoice->load('lines');
            $invoice->calculateTotals();
            $invoice->save();
        }

        return $reminder;
    }
}
