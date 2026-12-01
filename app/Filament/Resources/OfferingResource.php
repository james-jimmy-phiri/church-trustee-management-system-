<?php

namespace App\Filament\Resources;

use App\Enums\OfferingType;
use App\Enums\SundaySchoolClass;
use App\Filament\Actions\VoidAction;
use App\Filament\Concerns\AuthorizesResource;
use App\Filament\Resources\OfferingResource\Pages;
use App\Models\Offering;
use App\Models\User;
use App\Support\Money;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;

class OfferingResource extends Resource
{
    use AuthorizesResource;

    protected static ?string $model = Offering::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|\UnitEnum|null $navigationGroup = 'Money';

    protected static ?int $navigationSort = 1;

    protected static function permissionPrefix(): string
    {
        return 'offerings';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Offering')
                ->columns(2)
                ->schema([
                    DatePicker::make('service_date')
                        ->required()
                        ->native(false)
                        ->maxDate(now())
                        ->default(now()),
                    ToggleButtons::make('type')
                        ->options(OfferingType::class)
                        ->inline()
                        ->required()
                        ->live(),
                    Select::make('church_service_id')
                        ->relationship('churchService', 'name')
                        ->visible(fn (Get $get) => $get('type') === OfferingType::ChurchService->value)
                        ->required(fn (Get $get) => $get('type') === OfferingType::ChurchService->value),
                    ToggleButtons::make('sunday_school_class')
                        ->options(SundaySchoolClass::class)
                        ->inline()
                        ->visible(fn (Get $get) => $get('type') === OfferingType::SundaySchool->value)
                        ->required(fn (Get $get) => $get('type') === OfferingType::SundaySchool->value),
                    TextInput::make('amount')
                        ->label('Total (MWK)')
                        ->numeric()
                        ->required()
                        ->minValue(0.01)
                        ->extraInputAttributes(['class' => 'text-2xl']),
                    TextInput::make('cash_amount')->numeric()->default(0)->prefix('MWK'),
                    TextInput::make('mobile_money_amount')->label('Mobile money')->numeric()->default(0)->prefix('MWK'),
                    Textarea::make('description')->columnSpanFull(),
                    Select::make('counted_by')
                        ->label('First counter')
                        ->options(fn () => User::query()->where('is_active', true)->pluck('name', 'id'))
                        ->default(fn () => auth()->id())
                        ->required(),
                    Select::make('confirmed_by')
                        ->label('Second counter')
                        ->options(fn () => User::query()->where('is_active', true)->pluck('name', 'id'))
                        ->helperText('Leave empty if the second trustee will confirm later.'),
                    Toggle::make('duplicate_confirmed')
                        ->label('Confirm duplicate for this service/date')
                        ->helperText('Only needed if an offering for this service already exists.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('service_date')->date()->sortable(),
                TextColumn::make('day_of_week')->toggleable(),
                TextColumn::make('type')->badge(),
                TextColumn::make('churchService.name')->label('Service'),
                TextColumn::make('sunday_school_class')->label('Class'),
                TextColumn::make('amount')->formatStateUsing(fn ($state) => Money::format($state))->sortable(),
                IconColumn::make('confirmed_at')->boolean()->label('Confirmed'),
                IconColumn::make('voided_at')->boolean()->label('Voided'),
            ])
            ->filters([
                SelectFilter::make('type')->options(OfferingType::class),
                SelectFilter::make('sunday_school_class')->options(SundaySchoolClass::class),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('confirm')
                    ->label('Confirm count')
                    ->visible(fn (Offering $record) => $record->needsConfirmation()
                        && auth()->id() !== $record->counted_by
                        && auth()->user()?->can('offerings.create'))
                    ->requiresConfirmation()
                    ->action(function (Offering $record): void {
                        $record->update([
                            'confirmed_by' => auth()->id(),
                            'confirmed_at' => now(),
                        ]);
                        Notification::make()->title('Offering confirmed')->success()->send();
                    }),
                VoidAction::make()
                    ->visible(fn (Offering $record) => ! $record->isVoided() && auth()->user()?->can('offerings.void')),
            ])
            ->defaultSort('service_date', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOfferings::route('/'),
            'create' => Pages\CreateOffering::route('/create'),
            'edit' => Pages\EditOffering::route('/{record}/edit'),
        ];
    }
}
