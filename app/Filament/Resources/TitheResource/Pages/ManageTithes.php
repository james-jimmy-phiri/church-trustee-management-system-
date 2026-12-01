<?php

namespace App\Filament\Resources\TitheResource\Pages;

use App\Filament\Resources\TitheResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTithes extends ManageRecords
{
    protected static string $resource = TitheResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Record tithe')];
    }
}
