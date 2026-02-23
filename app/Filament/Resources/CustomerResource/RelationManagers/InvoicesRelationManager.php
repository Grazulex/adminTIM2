<?php

namespace App\Filament\Resources\CustomerResource\RelationManagers;

use App\Models\Invoice;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class InvoicesRelationManager extends RelationManager
{
    protected static string $relationship = 'invoices';

    protected static ?string $title = 'Facturen';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('invoice_number')
                    ->label('Factuurnr.')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created')
                    ->label('Datum')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_with_discount')
                    ->label('Totaal')
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (int $state): string => Invoice::STATUS_LABELS[$state] ?? 'Onbekend')
                    ->color(fn (int $state): string => match ($state) {
                        Invoice::STATUS_DRAFT => 'gray',
                        Invoice::STATUS_OPEN => 'warning',
                        Invoice::STATUS_CLOSED => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('term')
                    ->label('Vervaldatum')
                    ->date('d/m/Y'),
            ])
            ->defaultSort('created', 'desc')
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('Bekijken')
                    ->icon('heroicon-o-eye')
                    ->url(fn (Invoice $record) => route('filament.admin.resources.invoices.edit', $record)),
            ]);
    }
}
