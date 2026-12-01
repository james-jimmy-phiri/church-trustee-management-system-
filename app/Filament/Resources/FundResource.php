<?php

namespace App\Filament\Resources;

use App\Enums\FundType;
use App\Filament\Resources\FundResource\Pages;
use App\Filament\Resources\FundResource\RelationManagers\TransactionsRelationManager;
use App\Models\Fund;
use App\Support\Money;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FundResource extends Resource
{
    protected static ?string $model = Fund::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCircleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'Money';

    protected static ?int $navigationSort = 10;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('funds.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('funds.manage') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required(),
            Select::make('type')->options(FundType::class)->required()
                ->disableOptionWhen(fn (string $value) => $value === FundType::Tithe->value && ! auth()->user()?->can('tithes.manage')),
            Toggle::make('is_restricted')->default(true),
            Toggle::make('is_active')->default(true),
            Textarea::make('description'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('type')->badge(),
                TextColumn::make('balance')
                    ->state(fn (Fund $record) => Money::format($record->balance())),
            ])
            ->recordActions([
                EditAction::make()->visible(fn () => auth()->user()?->can('funds.manage')),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            TransactionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFunds::route('/'),
            'create' => Pages\CreateFund::route('/create'),
            'edit' => Pages\EditFund::route('/{record}/edit'),
        ];
    }
}
