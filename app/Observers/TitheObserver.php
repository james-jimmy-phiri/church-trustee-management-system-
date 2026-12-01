<?php

namespace App\Observers;

use App\Enums\FundType;
use App\Models\Fund;
use App\Models\Tithe;
use App\Services\LedgerService;
use Illuminate\Support\Facades\Auth;

class TitheObserver
{
    public function __construct(private LedgerService $ledger) {}

    public function creating(Tithe $tithe): void
    {
        $tithe->created_by ??= Auth::id();
        $tithe->fund_id ??= Fund::withoutGlobalScopes()->where('type', FundType::Tithe)->value('id');
    }

    public function created(Tithe $tithe): void
    {
        $fund = Fund::withoutGlobalScopes()->find($tithe->fund_id);
        $this->ledger->credit($fund, (string) $tithe->amount, $tithe->received_on, $tithe, 'Tithe');
    }
}
