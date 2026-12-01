<?php

namespace App\Filament\Resources;

use App\Enums\PledgeCampaignStatus;
use App\Filament\Actions\VoidAction;
use App\Filament\Concerns\AuthorizesResource;
use App\Filament\Resources\PledgeCampaignResource\Pages;
use App\Filament\Resources\PledgeCampaignResource\RelationManagers\MemberPledgesRelationManager;
use App\Filament\Resources\PledgeCampaignResource\RelationManagers\PaymentsRelationManager;
use App\Models\PledgeCampaign;
use App\Support\Money;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PledgeCampaignResource extends Resource
{
    use AuthorizesResource;

    protected static ?string $model = PledgeCampaign::class;

    protected static ?string $navigationLabel = 'Pledge campaigns';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static string|\UnitEnum|null $navigationGroup = 'Pledges';

    protected static function permissionPrefix(): string
    {
        return 'pledges';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('name')->required(),
                Select::make('category')->options([
                    'Building' => 'Building',
                    'Equipment' => 'Equipment',
                    'Ministry' => 'Ministry',
                    'Event' => 'Event',
                    'Other' => 'Other',
                ]),
                DatePicker::make('opened_on')->required()->native(false)->default(now()),
                DatePicker::make('due_on')->native(false),
                TextInput::make('target_amount')->numeric()->prefix('MWK')->required()->minValue(0.01),
                Select::make('status')->options(PledgeCampaignStatus::class)->default(PledgeCampaignStatus::Open),
                Textarea::make('description')->columnSpanFull(),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Progress')->columns(4)->schema([
                TextEntry::make('name'),
                TextEntry::make('target_amount')->formatStateUsing(fn ($state) => Money::format($state)),
                TextEntry::make('total_pledged')
                    ->state(fn (PledgeCampaign $record) => Money::format($record->totalPledged())),
                TextEntry::make('fund_balance')
                    ->label('Available in fund')
                    ->state(fn (PledgeCampaign $record) => Money::format($record->fund->balance())),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('category'),
                TextColumn::make('target_amount')->formatStateUsing(fn ($state) => Money::format($state)),
                TextColumn::make('due_on')->date(),
                TextColumn::make('status')->badge(),
            ])
            ->filters([
                SelectFilter::make('status')->options(PledgeCampaignStatus::class),
            ])
            ->recordActions([
                EditAction::make(),
                VoidAction::make()->visible(fn (PledgeCampaign $record) => ! $record->isVoided() && auth()->user()?->can('pledges.void')),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            MemberPledgesRelationManager::class,
            PaymentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPledgeCampaigns::route('/'),
            'create' => Pages\CreatePledgeCampaign::route('/create'),
            'edit' => Pages\EditPledgeCampaign::route('/{record}/edit'),
        ];
    }
}
