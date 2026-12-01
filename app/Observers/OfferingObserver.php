<?php

namespace App\Observers;

use App\Enums\FundType;
use App\Enums\OfferingType;
use App\Models\Fund;
use App\Models\Offering;
use App\Services\LedgerService;
use Illuminate\Support\Facades\Auth;

class OfferingObserver
{
    public function __construct(private LedgerService $ledger) {}

    public function creating(Offering $offering): void
    {
        $offering->day_of_week = $offering->service_date?->englishDayOfWeek;
        $offering->created_by ??= Auth::id();
        $offering->counted_by ??= Auth::id();

        if (! $offering->fund_id) {
            $type = $offering->type === OfferingType::SundaySchool
                ? FundType::SundaySchool
                : FundType::General;

            $offering->fund_id = Fund::query()->where('type', $type)->value('id');
        }
    }

    public function created(Offering $offering): void
    {
        $this->ledger->credit(
            $offering->fund,
            (string) $offering->amount,
            $offering->service_date,
            $offering,
            'Offering',
        );
    }
}
