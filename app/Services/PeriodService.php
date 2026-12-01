<?php

namespace App\Services;

use App\Enums\AccountingPeriodStatus;
use App\Exceptions\ClosedPeriodException;
use App\Models\AccountingPeriod;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;

class PeriodService
{
    public function ensureOpen(CarbonInterface $date): AccountingPeriod
    {
        $period = AccountingPeriod::query()->firstOrCreate(
            ['year' => $date->year, 'month' => $date->month],
            ['status' => AccountingPeriodStatus::Open],
        );

        if ($period->isClosed()) {
            throw new ClosedPeriodException("Accounting period {$period->label()} is locked. Ask the pastor to unlock it.");
        }

        return $period;
    }

    public function close(AccountingPeriod $period): void
    {
        $period->update([
            'status' => AccountingPeriodStatus::Closed,
            'closed_by' => Auth::id(),
            'closed_at' => now(),
        ]);
    }

    public function unlock(AccountingPeriod $period, string $reason): void
    {
        $period->update([
            'status' => AccountingPeriodStatus::Open,
            'unlock_reason' => $reason,
            'unlocked_by' => Auth::id(),
        ]);
    }
}
