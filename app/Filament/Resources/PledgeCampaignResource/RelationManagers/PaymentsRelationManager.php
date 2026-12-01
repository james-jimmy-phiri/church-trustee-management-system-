<?php

namespace App\Filament\Resources\PledgeCampaignResource\RelationManagers;

use App\Filament\Actions\VoidAction;
use App\Models\PledgePayment;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Payments & receipts';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('paid_on')->date(),
                TextColumn::make('memberPledge.member.name')->label('Member'),
                TextColumn::make('amount')->formatStateUsing(fn ($state) => Money::format($state)),
                TextColumn::make('paymentMethod.name'),
                TextColumn::make('receipt_number')->copyable(),
                TextColumn::make('voided_at')->label('Voided')->dateTime(),
            ])
            ->recordActions([
                Action::make('receipt')
                    ->label('Receipt PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->url(fn (PledgePayment $record) => route('pledge-payments.receipt', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (PledgePayment $record) => $record->receipt_number !== null),
                Action::make('whatsapp')
                    ->label('WhatsApp')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->color('success')
                    ->openUrlInNewTab()
                    ->url(function (PledgePayment $record): string {
                        $member = $record->memberPledge?->member;
                        $campaign = $record->memberPledge?->campaign;
                        $churchName = config('church.name', 'Eagles Nest');
                        $amount = Money::format($record->amount);
                        $receipt = $record->receipt_number;
                        $date = $record->paid_on?->format('d M Y');
                        $method = $record->paymentMethod?->name ?? 'Cash';

                        $msg = "Dear {$member?->name},\nThank you for your pledge payment of {$amount} towards \"{$campaign?->name}\" on {$date}.\nReceipt: {$receipt}\nMethod: {$method}\n\n{$churchName} Trustees. God bless you!";

                        $phone = preg_replace('/[^0-9]/', '', (string) ($member?->phone ?? ''));
                        if (str_starts_with($phone, '0') && strlen($phone) === 10) {
                            $phone = '265'.substr($phone, 1);
                        }

                        if ($phone) {
                            return 'https://wa.me/'.$phone.'?text='.rawurlencode($msg);
                        }

                        return 'https://api.whatsapp.com/send?text='.rawurlencode($msg);
                    })
                    ->visible(fn (PledgePayment $record) => ! $record->isVoided()),
                VoidAction::make()
                    ->visible(fn (PledgePayment $record) => ! $record->isVoided() && auth()->user()?->can('pledges.void')),
            ])
            ->defaultSort('paid_on', 'desc');
    }
}
