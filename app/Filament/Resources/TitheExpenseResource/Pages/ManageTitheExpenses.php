<?php

namespace App\Filament\Resources\TitheExpenseResource\Pages;

use App\Filament\Resources\TitheExpenseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTitheExpenses extends ManageRecords
{
    protected static string $resource = TitheExpenseResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
