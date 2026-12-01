<?php

namespace App\Filament\Resources;

use App\Filament\Actions\VoidAction;
use App\Filament\Resources\TitheExpenseResource\Pages;
use App\Models\TitheExpense;
use App\Support\Money;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TitheExpenseResource extends Resource
{
    protected static ?string $model = TitheExpense::class;

    protected static ?string $navigationLabel = 'Tithe expenses';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedNoSymbol;

    protected static string|\UnitEnum|null $navigationGroup = 'Pastor';

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('tithes.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('tithes.manage') ?? false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('expense_date')->required()->native(false)->default(now())->maxDate(now()),
            TextInput::make('amount')->numeric()->prefix('MWK')->required()->minValue(0.01),
            TextInput::make('supplier'),
            Textarea::make('description')->required(),
            FileUpload::make('voucher_path')->directory('tithe-vouchers')->image(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('expense_date')->date()->sortable(),
                TextColumn::make('description')->limit(40),
                TextColumn::make('amount')->formatStateUsing(fn ($state) => Money::format($state)),
            ])
            ->recordActions([
                EditAction::make()->visible(fn (TitheExpense $record) => ! $record->isVoided()),
                VoidAction::make()->visible(fn (TitheExpense $record) => ! $record->isVoided() && auth()->user()?->can('tithes.manage')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageTitheExpenses::route('/'),
        ];
    }
}
