<?php

namespace App\Filament\Resources\InventoryItemResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CustodyLogsRelationManager extends RelationManager
{
    protected static string $relationship = 'custodyLogs';

    protected static ?string $title = 'Custody history';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('handed_over_on')->date(),
                TextColumn::make('fromMember.name')->label('From'),
                TextColumn::make('toMember.name')->label('To'),
                TextColumn::make('notes'),
                TextColumn::make('recordedBy.name')->label('Recorded by'),
            ])
            ->defaultSort('handed_over_on', 'desc');
    }
}
