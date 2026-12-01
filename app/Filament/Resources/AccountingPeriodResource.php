<?php

namespace App\Filament\Resources;

use App\Enums\AccountingPeriodStatus;
use App\Filament\Resources\AccountingPeriodResource\Pages;
use App\Models\AccountingPeriod;
use App\Services\PeriodService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AccountingPeriodResource extends Resource
{
    protected static ?string $model = AccountingPeriod::class;

    protected static ?string $navigationLabel = 'Accounting periods';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedLockClosed;

    protected static string|\UnitEnum|null $navigationGroup = 'Administration';

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return (bool) ($user?->can('periods.close') || $user?->can('periods.unlock') || $user?->can('funds.view'));
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('year'),
                TextColumn::make('month'),
                TextColumn::make('status')->badge(),
                TextColumn::make('closedByUser.name')->label('Closed by'),
            ])
            ->recordActions([
                Action::make('close')
                    ->visible(fn (AccountingPeriod $record) => $record->status === AccountingPeriodStatus::Open && auth()->user()?->can('periods.close'))
                    ->requiresConfirmation()
                    ->action(function (AccountingPeriod $record): void {
                        app(PeriodService::class)->close($record);
                        Notification::make()->title('Period closed')->success()->send();
                    }),
                Action::make('unlock')
                    ->visible(fn (AccountingPeriod $record) => $record->isClosed() && auth()->user()?->can('periods.unlock'))
                    ->form([Textarea::make('reason')->required()])
                    ->action(function (AccountingPeriod $record, array $data): void {
                        app(PeriodService::class)->unlock($record, $data['reason']);
                        Notification::make()->title('Period unlocked')->warning()->send();
                    }),
            ])
            ->defaultSort('year', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageAccountingPeriods::route('/'),
        ];
    }
}
