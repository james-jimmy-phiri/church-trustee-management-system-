<?php

namespace App\Filament\Widgets;

use App\Enums\MaintenanceStatus;
use App\Enums\PledgeCampaignStatus;
use App\Models\InventoryMaintenanceLog;
use App\Models\Offering;
use App\Models\PledgeCampaign;
use Filament\Widgets\Widget;

class AlertsWidget extends Widget
{
    protected static ?int $sort = 2;

    protected string $view = 'filament.widgets.alerts-widget';

    public static function canView(): bool
    {
        return auth()->user()?->canSeeFinances() ?? false;
    }

    protected function getViewData(): array
    {
        return [
            'unconfirmedOfferings' => Offering::query()
                ->whereNull('voided_at')
                ->whereNull('confirmed_at')
                ->where('created_at', '<', now()->subHours(config('church.offering_confirm_hours', 24)))
                ->count(),
            'overdueCampaigns' => PledgeCampaign::query()
                ->where('status', PledgeCampaignStatus::Open)
                ->whereDate('due_on', '<', now())
                ->count(),
            'openRepairs' => InventoryMaintenanceLog::query()
                ->where('status', '!=', MaintenanceStatus::Resolved)
                ->count(),
        ];
    }
}
