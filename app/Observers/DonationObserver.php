<?php

namespace App\Observers;

use App\Enums\FundType;
use App\Models\Donation;
use App\Models\Fund;
use App\Services\LedgerService;
use Illuminate\Support\Facades\Auth;

class DonationObserver
{
    public function __construct(private LedgerService $ledger) {}

    public function creating(Donation $donation): void
    {
        $donation->created_by ??= Auth::id();
        $donation->fund_id ??= Fund::query()->where('type', FundType::Donation)->value('id');
    }

    public function created(Donation $donation): void
    {
        $this->ledger->credit(
            $donation->fund,
            (string) $donation->amount,
            $donation->received_on,
            $donation,
            'Well-wisher gift',
        );
    }
}
