<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InvoiceResource\Pages;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Reminder;
use App\Services\InvoiceNumberService;
use App\Services\ReminderService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Mail;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = 'Facturen';

    protected static ?string $modelLabel = 'Factuur';

    protected static ?string $pluralModelLabel = 'Facturen';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Factuur')
                    ->columns(3)
                    ->schema([
                        Forms\Components\Select::make('customer_id')
                            ->label('Klant')
                            ->relationship('customer', 'lastname')
                            ->getOptionLabelFromRecordUsing(fn (Customer $record) => $record->name)
                            ->searchable(['firstname', 'lastname'])
                            ->preload()
                            ->required(),
                        Forms\Components\DateTimePicker::make('created')
                            ->label('Datum')
                            ->default(now())
                            ->required(),
                        Forms\Components\DatePicker::make('term')
                            ->label('Vervaldatum')
                            ->default(now()->addMonth()),
                        Forms\Components\TextInput::make('invoice_number')
                            ->label('Factuurnummer')
                            ->disabled()
                            ->dehydrated(),
                        Forms\Components\TextInput::make('reference')
                            ->label('Referentie')
                            ->maxLength(25),
                        Forms\Components\TextInput::make('reference_paiement')
                            ->label('Gestructureerde mededeling')
                            ->disabled()
                            ->dehydrated(),
                    ]),

                Forms\Components\Section::make('Korting')
                    ->columns(3)
                    ->collapsed()
                    ->schema([
                        Forms\Components\TextInput::make('discount')
                            ->label('Korting')
                            ->numeric()
                            ->default(0),
                        Forms\Components\Select::make('discount_type')
                            ->label('Type')
                            ->options([
                                '€' => '€ (vast bedrag)',
                                '%' => '% (percentage)',
                            ])
                            ->default('€'),
                        Forms\Components\Textarea::make('discount_comment')
                            ->label('Opmerking korting')
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Factuurlijnen')
                    ->schema([
                        Forms\Components\Repeater::make('lines')
                            ->relationship()
                            ->label('')
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label('Omschrijving')
                                    ->required()
                                    ->columnSpan(4),
                                Forms\Components\TextInput::make('price')
                                    ->label('Prijs')
                                    ->numeric()
                                    ->required()
                                    ->columnSpan(2),
                                Forms\Components\TextInput::make('quantity')
                                    ->label('Aantal')
                                    ->numeric()
                                    ->default(1)
                                    ->required()
                                    ->columnSpan(1),
                                Forms\Components\Select::make('tax_rate')
                                    ->label('BTW')
                                    ->options([
                                        '0' => '0%',
                                        '0.06' => '6%',
                                        '0.12' => '12%',
                                        '0.21' => '21%',
                                    ])
                                    ->default('0.21')
                                    ->required()
                                    ->columnSpan(1),
                            ])
                            ->columns(8)
                            ->defaultItems(1)
                            ->reorderable(false)
                            ->addActionLabel('Lijn toevoegen'),
                    ]),

                Forms\Components\Section::make('Betaling')
                    ->columns(2)
                    ->collapsed()
                    ->schema([
                        Forms\Components\DatePicker::make('paiement')
                            ->label('Betaaldatum'),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(Invoice::STATUS_LABELS)
                            ->default(Invoice::STATUS_DRAFT)
                            ->disabled(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('invoice_number')
                    ->label('Factuurnr.')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('customer.lastname')
                    ->label('Klant')
                    ->formatStateUsing(fn ($record) => $record->customer?->name)
                    ->searchable(['customer.firstname', 'customer.lastname'])
                    ->sortable(),
                Tables\Columns\TextColumn::make('created')
                    ->label('Datum')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('term')
                    ->label('Vervaldatum')
                    ->date('d/m/Y')
                    ->sortable()
                    ->color(fn (Invoice $record) => $record->isOverdue() ? 'danger' : null),
                Tables\Columns\TextColumn::make('total_with_discount')
                    ->label('Totaal')
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('reference_paiement')
                    ->label('Mededeling')
                    ->toggleable(isToggledHiddenByDefault: true),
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
                Tables\Columns\TextColumn::make('reminders_count')
                    ->label('Herinneringen')
                    ->counts('reminders')
                    ->badge()
                    ->color('danger'),
            ])
            ->defaultSort('created', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(Invoice::STATUS_LABELS),
                Tables\Filters\Filter::make('overdue')
                    ->label('Achterstallig')
                    ->query(fn (Builder $query) => $query
                        ->where('status', Invoice::STATUS_OPEN)
                        ->where('term', '<', now())),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('Bewerken'),

                Tables\Actions\Action::make('open')
                    ->label('Openen')
                    ->icon('heroicon-o-lock-open')
                    ->color('warning')
                    ->visible(fn (Invoice $record) => $record->isDraft())
                    ->requiresConfirmation()
                    ->modalHeading('Factuur openen')
                    ->modalDescription('Er wordt een factuurnummer en gestructureerde mededeling toegekend. Deze actie is onomkeerbaar.')
                    ->action(function (Invoice $record) {
                        $service = new InvoiceNumberService();
                        $number = $service->getNextNumber();

                        $record->status = Invoice::STATUS_OPEN;
                        $record->invoice_number = $number;
                        $record->reference_paiement = $service->generateStructuredCommunication($number);

                        $record->load('lines');
                        $record->calculateTotals();
                        $record->save();

                        Notification::make()
                            ->title('Factuur geopend')
                            ->body("Nr. {$number}")
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('paid')
                    ->label('Betaald')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Invoice $record) => $record->isOpen())
                    ->requiresConfirmation()
                    ->action(function (Invoice $record) {
                        $record->status = Invoice::STATUS_CLOSED;
                        $record->paiement = now();
                        $record->save();

                        Notification::make()
                            ->title('Factuur als betaald gemarkeerd')
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('reminder')
                    ->label('Herinnering')
                    ->icon('heroicon-o-bell-alert')
                    ->color('danger')
                    ->visible(fn (Invoice $record) => $record->isOpen())
                    ->requiresConfirmation()
                    ->modalHeading('Herinnering versturen')
                    ->modalDescription(function (Invoice $record) {
                        $nextType = Reminder::getNextType($record);
                        $cost = Reminder::TYPE_COSTS[$nextType] ?? 0;
                        $label = Reminder::TYPE_LABELS[$nextType] ?? '';

                        $msg = "Type: {$label}";
                        if ($cost > 0) {
                            $msg .= "\nKosten toegevoegd aan factuur: {$cost}€";
                        }
                        if ($record->customer?->email) {
                            $msg .= "\nEr wordt een e-mail verstuurd naar: {$record->customer->email}";
                        } else {
                            $msg .= "\nGeen e-mailadres ingesteld voor deze klant.";
                        }

                        return $msg;
                    })
                    ->action(function (Invoice $record) {
                        $service = new ReminderService();
                        $reminder = $service->createReminder($record);

                        if ($record->customer?->email) {
                            try {
                                $pdf = Pdf::loadView('pdf.invoice', ['invoice' => $record->fresh(['lines', 'reminders', 'customer'])]);

                                Mail::send('emails.reminder', ['invoice' => $record, 'reminder' => $reminder], function ($message) use ($record, $pdf) {
                                    $message->to($record->customer->email)
                                        ->from(config('mail.from.address'), config('mail.from.name'))
                                        ->subject("Herinnering factuur nr. {$record->invoice_number}")
                                        ->attachData($pdf->output(), "factuur-{$record->invoice_number}.pdf", [
                                            'mime' => 'application/pdf',
                                        ]);
                                });

                                Notification::make()
                                    ->title('Herinnering verstuurd')
                                    ->body("E-mail verstuurd naar {$record->customer->email}")
                                    ->success()
                                    ->send();
                            } catch (\Exception $e) {
                                Notification::make()
                                    ->title('Herinnering aangemaakt maar e-mail niet verstuurd')
                                    ->body($e->getMessage())
                                    ->warning()
                                    ->send();
                            }
                        } else {
                            Notification::make()
                                ->title('Herinnering aangemaakt')
                                ->body('Geen e-mailadres voor deze klant')
                                ->warning()
                                ->send();
                        }
                    }),

                Tables\Actions\Action::make('pdf')
                    ->label('PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('info')
                    ->visible(fn (Invoice $record) => ! $record->isDraft())
                    ->url(fn (Invoice $record) => route('invoice.pdf', $record))
                    ->openUrlInNewTab(),

                Tables\Actions\Action::make('send')
                    ->label('Versturen')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('primary')
                    ->visible(fn (Invoice $record) => $record->isOpen() && $record->customer?->email)
                    ->requiresConfirmation()
                    ->modalHeading('Factuur versturen')
                    ->modalDescription(fn (Invoice $record) => "Factuur nr. {$record->invoice_number} versturen naar {$record->customer?->email}")
                    ->action(function (Invoice $record) {
                        try {
                            $record->load(['lines', 'reminders', 'customer']);
                            $pdf = Pdf::loadView('pdf.invoice', ['invoice' => $record]);

                            Mail::send('emails.invoice', ['invoice' => $record], function ($message) use ($record, $pdf) {
                                $message->to($record->customer->email)
                                    ->from(config('mail.from.address'), config('mail.from.name'))
                                    ->subject("Factuur nr. {$record->invoice_number}")
                                    ->attachData($pdf->output(), "factuur-{$record->invoice_number}.pdf", [
                                        'mime' => 'application/pdf',
                                    ]);
                            });

                            Notification::make()
                                ->title('Factuur verstuurd')
                                ->body("E-mail verstuurd naar {$record->customer->email}")
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Fout bij versturen e-mail')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            InvoiceResource\RelationManagers\RemindersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInvoices::route('/'),
            'create' => Pages\CreateInvoice::route('/create'),
            'edit' => Pages\EditInvoice::route('/{record}/edit'),
        ];
    }
}
