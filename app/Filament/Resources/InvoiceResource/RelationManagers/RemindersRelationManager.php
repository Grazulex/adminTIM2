<?php

namespace App\Filament\Resources\InvoiceResource\RelationManagers;

use App\Models\Reminder;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class RemindersRelationManager extends RelationManager
{
    protected static string $relationship = 'reminders';

    protected static ?string $title = 'Herinneringen';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created')
                    ->label('Datum')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (int $state): string => Reminder::TYPE_LABELS[$state] ?? 'Inconnu')
                    ->color(fn (int $state): string => match ($state) {
                        Reminder::TYPE_FIRST => 'info',
                        Reminder::TYPE_SECOND => 'warning',
                        Reminder::TYPE_THIRD, Reminder::TYPE_FOURTH => 'danger',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('created', 'desc');
    }
}
