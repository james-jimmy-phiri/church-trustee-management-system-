<?php

namespace App\Filament\Resources;

use App\Enums\ExpenseStatus;
use App\Enums\FundType;
use App\Filament\Actions\VoidAction;
use App\Filament\Concerns\AuthorizesResource;
use App\Filament\Resources\ExpenseResource\Pages;
use App\Models\Expense;
use App\Models\Fund;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use App\Services\ExpenseWorkflowService;
use Illuminate\Support\Facades\Auth;

class ExpenseResource extends Resource
{
    use AuthorizesResource;

    protected static ?string $model = Expense::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowTrendingDown;

    protected static string|\UnitEnum|null $navigationGroup = 'Money';

    protected static ?int $navigationSort = 3;

    protected static function permissionPrefix(): string
    {
        return 'expenses';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Expense')->columns(2)->schema([
                DatePicker::make('expense_date')->required()->native(false)->default(now())->maxDate(now()),
                Select::make('fund_id')
                    ->label('Fund / Source')
                    ->relationship('fund', 'name')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->live()
                    ->helperText(function (Get $get) {
                        $fundId = $get('fund_id');
                        if (! $fundId) {
                            return null;
                        }
                        $fund = Fund::find($fundId);
                        if (! $fund) {
                            return null;
                        }

                        $campaign = $fund->pledgeCampaign;
                        $prefix = $campaign ? "[Campaign: {$campaign->name}] " : '';

                        return $prefix.'Available balance: '.Money::format($fund->balance());
                    }),
                Select::make('expense_category_id')->relationship('category', 'name')->preload(),
                TextInput::make('supplier'),
                TextInput::make('source_specification')
                    ->label(function (Get $get) {
                        $fundId = $get('fund_id');
                        $fund = $fundId ? Fund::find($fundId) : null;
                        if ($fund?->type === FundType::Donation) {
                            return 'Well-wisher donor name & details';
                        }
                        if ($fund?->type === FundType::Other) {
                            return 'Specific source / purpose details';
                        }

                        return 'Source specification';
                    })
                    ->visible(function (Get $get) {
                        $fundId = $get('fund_id');
                        if (! $fundId) {
                            return false;
                        }
                        $fund = Fund::find($fundId);

                        return in_array($fund?->type, [FundType::Donation, FundType::Other], true);
                    })
                    ->required(function (Get $get) {
                        $fundId = $get('fund_id');
                        if (! $fundId) {
                            return false;
                        }
                        $fund = Fund::find($fundId);

                        return in_array($fund?->type, [FundType::Donation, FundType::Other], true);
                    })
                    ->helperText('Required: please specify the well-wisher donor or source details.')
                    ->columnSpanFull(),
                TextInput::make('quantity')->numeric()->live(onBlur: true)
                    ->afterStateUpdated(function (Get $get, Set $set): void {
                        $qty = (float) $get('quantity');
                        $unit = (float) $get('unit_cost');
                        if ($qty && $unit) {
                            $set('amount', round($qty * $unit, 2));
                        }
                    }),
                TextInput::make('unit_cost')->numeric()->prefix('MWK')->live(onBlur: true)
                    ->afterStateUpdated(function (Get $get, Set $set): void {
                        $qty = (float) $get('quantity');
                        $unit = (float) $get('unit_cost');
                        if ($qty && $unit) {
                            $set('amount', round($qty * $unit, 2));
                        }
                    }),
                TextInput::make('amount')
                    ->numeric()
                    ->prefix('MWK')
                    ->required()
                    ->minValue(0.01)
                    ->live(onBlur: true)
                    ->helperText(function (Get $get) {
                        $fundId = $get('fund_id');
                        $amount = (float) $get('amount');
                        if (! $fundId || ! $amount) {
                            return null;
                        }
                        $fund = Fund::find($fundId);
                        if (! $fund) {
                            return null;
                        }
                        $balance = (float) $fund->balance();
                        $limit = (float) config('church.expense_approval_limit', 200000);
                        $notes = [];
                        if ($amount > $balance) {
                            $notes[] = '⚠️ Exceeds fund balance ('.Money::format($balance).'). Requires Pastor Override.';
                        }
                        if ($amount >= $limit) {
                            $notes[] = 'ℹ️ Requires Pastor Approval (limit: '.Money::format($limit).').';
                        }

                        return count($notes) ? implode(' | ', $notes) : '✓ Within available balance.';
                    }),
                Textarea::make('description')->required()->columnSpanFull(),
                FileUpload::make('voucher_path')->directory('vouchers')->image()->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('expense_date')->date()->sortable(),
                TextColumn::make('description')->limit(40)->searchable(),
                TextColumn::make('fund.name'),
                TextColumn::make('amount')->formatStateUsing(fn ($state) => Money::format($state)),
                TextColumn::make('status')->badge(),
                TextColumn::make('approvedByUser.name')->label('Approver')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(ExpenseStatus::class),
                SelectFilter::make('fund_id')->relationship('fund', 'name'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()->visible(fn (Expense $record) => $record->isPending() || $record->status === ExpenseStatus::Draft),
                Action::make('approve')
                    ->color('success')
                    ->visible(fn (Expense $record) => $record->isPending() && auth()->user()?->can('approve', $record))
                    ->requiresConfirmation()
                    ->form([
                        Textarea::make('comment'),
                    ])
                    ->action(function (Expense $record, array $data): void {
                        app(ExpenseWorkflowService::class)->approve($record, Auth::user(), $data['comment'] ?? null);
                        Notification::make()->title('Expense approved')->success()->send();
                    }),
                Action::make('reject')
                    ->color('danger')
                    ->visible(fn (Expense $record) => $record->isPending() && auth()->user()?->can('approve', $record))
                    ->form([Textarea::make('comment')->required()])
                    ->action(function (Expense $record, array $data): void {
                        app(ExpenseWorkflowService::class)->reject($record, Auth::user(), $data['comment']);
                        Notification::make()->title('Expense rejected')->warning()->send();
                    }),
                VoidAction::make()
                    ->visible(fn (Expense $record) => $record->status === ExpenseStatus::Approved && auth()->user()?->can('expenses.void')),
            ])
            ->defaultSort('expense_date', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExpenses::route('/'),
            'create' => Pages\CreateExpense::route('/create'),
            'edit' => Pages\EditExpense::route('/{record}/edit'),
        ];
    }
}
