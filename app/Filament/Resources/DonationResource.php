<?php

namespace App\Filament\Resources;

use App\Filament\Actions\VoidAction;
use App\Filament\Concerns\AuthorizesResource;
use App\Filament\Resources\DonationResource\Pages;
use App\Models\Donation;
use App\Support\Money;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DonationResource extends Resource
{
    use AuthorizesResource;

    protected static ?string $model = Donation::class;

    protected static ?string $navigationLabel = 'Well-wishers';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static string|\UnitEnum|null $navigationGroup = 'Money';

    protected static ?int $navigationSort = 4;

    protected static function permissionPrefix(): string
    {
        return 'donations';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('donor_name')->required(),
            TextInput::make('phone'),
            DatePicker::make('received_on')->required()->native(false)->default(now())->maxDate(now()),
            TextInput::make('amount')->numeric()->prefix('MWK')->required()->minValue(0.01),
            Select::make('payment_method_id')->relationship('paymentMethod', 'name')->preload(),
            TextInput::make('reference'),
            Textarea::make('description')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('received_on')->date()->sortable(),
                TextColumn::make('donor_name')->searchable(),
                TextColumn::make('amount')->formatStateUsing(fn ($state) => Money::format($state)),
                TextColumn::make('paymentMethod.name'),
                TextColumn::make('voided_at')->dateTime()->label('Voided'),
            ])
            ->recordActions([
                EditAction::make()->visible(fn (Donation $record) => ! $record->isVoided()),
                VoidAction::make()->visible(fn (Donation $record) => ! $record->isVoided() && auth()->user()?->can('donations.void')),
            ])
            ->defaultSort('received_on', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageDonations::route('/'),
        ];
    }
}
