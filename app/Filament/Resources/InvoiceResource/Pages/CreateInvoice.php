<?php

namespace App\Filament\Resources\InvoiceResource\Pages;

use App\Filament\Resources\InvoiceResource;
use Filament\Resources\Pages\CreateRecord;

class CreateInvoice extends CreateRecord
{
    protected static string $resource = InvoiceResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created'] = $data['created'] ?? now();
        $data['term'] = $data['term'] ?? now()->addMonth();
        $data['status'] = 0;

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->load('lines');
        $this->record->calculateTotals();
        $this->record->save();
    }
}
