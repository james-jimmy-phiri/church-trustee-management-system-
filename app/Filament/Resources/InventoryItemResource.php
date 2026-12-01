<?php

namespace App\Filament\Resources;

use App\Enums\InventoryCondition;
use App\Filament\Concerns\AuthorizesResource;
use App\Filament\Resources\InventoryItemResource\Pages;
use App\Filament\Resources\InventoryItemResource\RelationManagers\CustodyLogsRelationManager;
use App\Filament\Resources\InventoryItemResource\RelationManagers\MaintenanceLogsRelationManager;
use App\Models\InventoryItem;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InventoryItemResource extends Resource
{
    use AuthorizesResource;

    protected static ?string $model = InventoryItem::class;

    protected static ?string $navigationLabel = 'Inventory';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static string|\UnitEnum|null $navigationGroup = 'Assets';

    protected static function permissionPrefix(): string
    {
        return 'inventory';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('tag')->required()->unique(ignoreRecord: true),
                TextInput::make('name')->required(),
                Select::make('inventory_category_id')->relationship('category', 'name')->preload(),
                TextInput::make('quantity')->numeric()->default(1)->required(),
                TextInput::make('serial_number'),
                DatePicker::make('purchased_on')->native(false),
                TextInput::make('purchase_cost')->numeric()->prefix('MWK'),
                Select::make('condition')->options(InventoryCondition::class)->default(InventoryCondition::Good),
                TextInput::make('location'),
                Select::make('custodian_id')->relationship('custodian', 'name')->searchable()->preload(),
                FileUpload::make('photo_path')->image()->directory('inventory')->columnSpanFull(),
                Textarea::make('notes')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tag')->searchable(),
                TextColumn::make('name')->searchable(),
                TextColumn::make('category.name'),
                TextColumn::make('condition')->badge(),
                TextColumn::make('custodian.name'),
                TextColumn::make('location'),
            ])
            ->filters([
                SelectFilter::make('condition')->options(InventoryCondition::class),
                SelectFilter::make('inventory_category_id')->relationship('category', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            CustodyLogsRelationManager::class,
            MaintenanceLogsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInventoryItems::route('/'),
            'create' => Pages\CreateInventoryItem::route('/create'),
            'edit' => Pages\EditInventoryItem::route('/{record}/edit'),
        ];
    }
}
