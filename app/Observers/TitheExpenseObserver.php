<?php

namespace App\Observers;

use App\Enums\FundType;
use App\Models\Fund;
use App\Models\TitheExpense;
use App\Services\LedgerService;
use Illuminate\Support\Facades\Auth;

class TitheExpenseObserver
{
    public function __construct(private LedgerService $ledger) {}

    public function creating(TitheExpense $expense): void
    {
        $expense->created_by ??= Auth::id();
        $expense->fund_id ??= Fund::withoutGlobalScopes()->where('type', FundType::Tithe)->value('id');
    }

    public function created(TitheExpense $expense): void
    {
        $fund = Fund::withoutGlobalScopes()->find($expense->fund_id);
        $this->ledger->debit($fund, (string) $expense->amount, $expense->expense_date, $expense, $expense->description, true);
    }
}
