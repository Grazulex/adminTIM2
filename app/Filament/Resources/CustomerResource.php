<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerResource\Pages;
use App\Models\Customer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'Klanten';

    protected static ?string $modelLabel = 'Klant';

    protected static ?string $pluralModelLabel = 'Klanten';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Gegevens')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('company_id')
                            ->label('Bedrijf')
                            ->relationship('company', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),
                        Forms\Components\Select::make('locale')
                            ->label('Taal')
                            ->options([
                                'fr_FR' => 'Français',
                                'nl_BE' => 'Nederlands',
                                'en_GB' => 'English',
                            ])
                            ->default('en_GB'),
                        Forms\Components\TextInput::make('firstname')
                            ->label('Voornaam')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('lastname')
                            ->label('Achternaam')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->label('E-mail')
                            ->email()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('vat')
                            ->label('BTW-nummer')
                            ->maxLength(128),
                    ]),

                Forms\Components\Section::make('Adres')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('adress1')
                            ->label('Adres 1')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('adress2')
                            ->label('Adres 2')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('adress3')
                            ->label('Adres 3')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('zip')
                            ->label('Postcode')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('city')
                            ->label('Stad')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('country')
                            ->label('Land')
                            ->default('BE')
                            ->maxLength(5),
                    ]),

                Forms\Components\Section::make('Facturatieadres (indien anders)')
                    ->columns(2)
                    ->collapsed()
                    ->schema([
                        Forms\Components\TextInput::make('firstname_location')
                            ->label('Voornaam (facturatie)')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('lastname_location')
                            ->label('Achternaam (facturatie)')
                            ->maxLength(255),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                Tables\Columns\TextColumn::make('lastname')
                    ->label('Achternaam')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('firstname')
                    ->label('Voornaam')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('company.name')
                    ->label('Bedrijf')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->label('E-mail')
                    ->searchable(),
                Tables\Columns\TextColumn::make('city')
                    ->label('Stad')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('country')
                    ->label('Land')
                    ->sortable(),
                Tables\Columns\TextColumn::make('vat')
                    ->label('BTW')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('lastname')
            ->filters([
                Tables\Filters\SelectFilter::make('company_id')
                    ->label('Bedrijf')
                    ->relationship('company', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('country')
                    ->label('Land')
                    ->options(fn () => Customer::query()
                        ->whereNotNull('country')
                        ->distinct()
                        ->pluck('country', 'country')
                        ->toArray()),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('Bewerken'),
                Tables\Actions\ViewAction::make()
                    ->label('Bekijken'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->label('Verwijderen'),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            CustomerResource\RelationManagers\InvoicesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomers::route('/'),
            'create' => Pages\CreateCustomer::route('/create'),
            'edit' => Pages\EditCustomer::route('/{record}/edit'),
        ];
    }
}
