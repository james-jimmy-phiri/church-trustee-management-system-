<?php

namespace App\Filament\Resources\InventoryItemResource\RelationManagers;

use App\Enums\MaintenanceStatus;
use App\Models\Expense;
use App\Support\Money;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class MaintenanceLogsRelationManager extends RelationManager
{
    protected static string $relationship = 'maintenanceLogs';

    protected static ?string $title = 'Repairs & issues';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('issue')->required(),
            DatePicker::make('reported_on')->required()->native(false)->default(now()),
            Select::make('status')->options(MaintenanceStatus::class)->default(MaintenanceStatus::Open),
            TextInput::make('cost')->numeric()->prefix('MWK'),
            Select::make('expense_id')
                ->label('Linked Expense Voucher')
                ->relationship('expense', 'description')
                ->getOptionLabelFromRecordUsing(fn (Expense $record) => ($record->expense_date?->format('d M Y') ?? '')." — {$record->description} (".Money::format($record->amount).')')
                ->searchable()
                ->preload()
                ->helperText('Optional: link to an existing expense recorded for this repair.'),
            Textarea::make('resolution_notes')->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reported_on')->date(),
                TextColumn::make('issue')->limit(40),
                TextColumn::make('status')->badge(),
                TextColumn::make('cost')->formatStateUsing(fn ($state) => $state ? Money::format($state) : '—'),
                TextColumn::make('expense.description')->label('Expense')->limit(30),
            ])
            ->headerActions([
                CreateAction::make()->mutateFormDataUsing(function (array $data): array {
                    $data['reported_by'] = Auth::id();

                    return $data;
                }),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
