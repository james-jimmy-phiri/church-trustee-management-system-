<?php

namespace App\Filament\Resources\PledgeCampaignResource\RelationManagers;

use App\Filament\Actions\VoidAction;
use App\Models\MemberPledge;
use App\Models\PaymentMethod;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MemberPledgesRelationManager extends RelationManager
{
    protected static string $relationship = 'memberPledges';

    protected static ?string $title = 'Commitments';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('member_id')
                ->relationship('member', 'name')
                ->searchable()
                ->preload()
                ->createOptionForm([
                    TextInput::make('name')->required(),
                    TextInput::make('phone'),
                    TextInput::make('email')->email(),
                ])
                ->required(),
            TextInput::make('pledged_amount')->numeric()->prefix('MWK')->required()->minValue(0.01),
            Textarea::make('notes'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('member.name')->searchable(),
                TextColumn::make('pledged_amount')->formatStateUsing(fn ($state) => Money::format($state)),
                TextColumn::make('paid')
                    ->state(fn (MemberPledge $record) => Money::format($record->totalPaid())),
                TextColumn::make('outstanding')
                    ->state(fn (MemberPledge $record) => Money::format($record->outstanding())),
            ])
            ->headerActions([
                CreateAction::make()->label('Add commitment'),
            ])
            ->recordActions([
                Action::make('pay')
                    ->label('Record payment')
                    ->icon('heroicon-o-banknotes')
                    ->visible(fn (MemberPledge $record) => ! $record->isVoided() && auth()->user()?->can('pledges.create'))
                    ->form([
                        DatePicker::make('paid_on')->required()->native(false)->default(now())->maxDate(now()),
                        TextInput::make('amount')->numeric()->prefix('MWK')->required()->minValue(0.01),
                        Select::make('payment_method_id')
                            ->label('Payment method')
                            ->options(fn () => PaymentMethod::query()->where('is_active', true)->pluck('name', 'id'))
                            ->required(),
                        TextInput::make('reference'),
                    ])
                    ->action(function (MemberPledge $record, array $data): void {
                        $payment = $record->payments()->create($data);

                        Notification::make()
                            ->title('Payment recorded')
                            ->body('Receipt '.$payment->receipt_number)
                            ->success()
                            ->send();
                    }),
                VoidAction::make()
                    ->visible(fn (MemberPledge $record) => ! $record->isVoided() && auth()->user()?->can('pledges.void')),
            ]);
    }
}
