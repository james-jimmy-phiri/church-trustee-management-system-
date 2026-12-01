<?php

namespace App\Filament\Resources\OfferingResource\Pages;

use App\Filament\Actions\VoidAction;
use App\Filament\Resources\OfferingResource;
use App\Models\Offering;
use Filament\Resources\Pages\EditRecord;

class EditOffering extends EditRecord
{
    protected static string $resource = OfferingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            VoidAction::make()
                ->visible(fn () => ! $this->record->isVoided() && auth()->user()?->can('offerings.void')),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['amount'], $data['type'], $data['service_date'], $data['fund_id']);

        return $data;
    }
}
