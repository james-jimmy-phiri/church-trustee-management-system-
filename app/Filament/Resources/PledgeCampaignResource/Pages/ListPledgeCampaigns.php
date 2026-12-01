<?php

namespace App\Filament\Resources\PledgeCampaignResource\Pages;

use App\Filament\Resources\PledgeCampaignResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPledgeCampaigns extends ListRecords
{
    protected static string $resource = PledgeCampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
