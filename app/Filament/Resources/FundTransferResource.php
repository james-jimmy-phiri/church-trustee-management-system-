<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FundTransferResource\Pages;
use App\Models\FundTransfer;
use App\Services\LedgerService;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class FundTransferResource extends Resource
{
    protected static ?string $model = FundTransfer::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|\UnitEnum|null $navigationGroup = 'Money';

    protected static ?int $navigationSort = 11;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('funds.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('expenses.create') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('from_fund_id')->relationship('fromFund', 'name')->required(),
            Select::make('to_fund_id')->relationship('toFund', 'name')->required(),
            TextInput::make('amount')->numeric()->prefix('MWK')->required()->minValue(0.01),
            DatePicker::make('transferred_on')->required()->native(false)->default(now()),
            Textarea::make('reason')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('transferred_on')->date(),
                TextColumn::make('fromFund.name')->label('From'),
                TextColumn::make('toFund.name')->label('To'),
                TextColumn::make('amount')->formatStateUsing(fn ($state) => Money::format($state)),
                TextColumn::make('status')->badge(),
            ])
            ->recordActions([
                Action::make('approve')
                    ->visible(fn (FundTransfer $record) => $record->status === 'pending' && auth()->user()?->can('expenses.approve'))
                    ->requiresConfirmation()
                    ->action(function (FundTransfer $record): void {
                        $record->update([
                            'status' => 'approved',
                            'approved_by' => Auth::id(),
                            'approved_at' => now(),
                        ]);
                        app(LedgerService::class)->transfer($record, Auth::user()?->can('expenses.approve') ?? false);
                        Notification::make()->title('Transfer posted')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageFundTransfers::route('/'),
        ];
    }
}
