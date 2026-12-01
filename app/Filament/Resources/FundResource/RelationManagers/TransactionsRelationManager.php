<?php

namespace App\Filament\Resources\FundResource\RelationManagers;

use App\Support\Money;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TransactionsRelationManager extends RelationManager
{
    protected static string $relationship = 'transactions';

    protected static ?string $title = 'Ledger';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('txn_date')->date(),
                TextColumn::make('direction')->badge(),
                TextColumn::make('amount')->formatStateUsing(fn ($state) => Money::format($state)),
                TextColumn::make('source_type')->label('Source'),
                TextColumn::make('reason'),
                TextColumn::make('createdBy.name')->label('By'),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
