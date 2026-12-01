<?php

namespace App\Filament\Widgets;

use App\Models\Fund;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FundBalancesWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        return auth()->user()?->can('funds.view') ?? false;
    }

    protected function getStats(): array
    {
        return Fund::query()
            ->where('is_active', true)
            ->get()
            ->map(fn (Fund $fund) => Stat::make($fund->name, Money::format($fund->balance()))
                ->description($fund->type->label()))
            ->all();
    }
}
