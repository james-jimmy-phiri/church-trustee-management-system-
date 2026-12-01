<?php

namespace App\Filament\Resources;

use App\Filament\Actions\VoidAction;
use App\Filament\Resources\TitheResource\Pages;
use App\Models\Tithe;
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

class TitheResource extends Resource
{
    protected static ?string $model = Tithe::class;

    protected static ?string $navigationLabel = 'Tithe income';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedLockClosed;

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
            DatePicker::make('received_on')->required()->native(false)->default(now())->maxDate(now()),
            TextInput::make('amount')->numeric()->prefix('MWK')->required()->minValue(0.01),
            Select::make('member_id')->relationship('member', 'name')->searchable()->preload(),
            Select::make('payment_method_id')->relationship('paymentMethod', 'name')->preload(),
            TextInput::make('reference'),
            Textarea::make('notes'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('received_on')->date()->sortable(),
                TextColumn::make('amount')->formatStateUsing(fn ($state) => Money::format($state)),
                TextColumn::make('member.name'),
                TextColumn::make('paymentMethod.name'),
            ])
            ->recordActions([
                EditAction::make()->visible(fn (Tithe $record) => ! $record->isVoided()),
                VoidAction::make()->visible(fn (Tithe $record) => ! $record->isVoided() && auth()->user()?->can('tithes.manage')),
            ])
            ->defaultSort('received_on', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageTithes::route('/'),
        ];
    }
}
