<?php

namespace App\Filament\Actions;

use App\Services\VoidRecordService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;

class VoidAction extends Action
{
    public static function make(?string $name = 'void'): static
    {
        return parent::make($name)
            ->label('Void')
            ->color('danger')
            ->icon('heroicon-o-x-circle')
            ->requiresConfirmation()
            ->modalHeading('Void this record')
            ->modalDescription('The original row stays in the system. A reversing ledger entry is written.')
            ->form([
                Textarea::make('reason')
                    ->label('Reason')
                    ->required()
                    ->rows(3),
            ])
            ->action(function ($record, array $data): void {
                app(VoidRecordService::class)->void($record, $data['reason']);

                Notification::make()
                    ->title('Record voided')
                    ->success()
                    ->send();
            });
    }
}
