<?php

namespace App\Observers;

use App\Enums\FundType;
use App\Models\Fund;
use App\Models\PledgeCampaign;
use Illuminate\Support\Facades\Auth;

class PledgeCampaignObserver
{
    public function creating(PledgeCampaign $campaign): void
    {
        $campaign->created_by ??= Auth::id();

        if (! $campaign->fund_id) {
            $fund = Fund::query()->create([
                'name' => $campaign->name,
                'type' => FundType::Pledge,
                'is_restricted' => true,
                'is_active' => true,
                'description' => $campaign->description,
            ]);
            $campaign->fund_id = $fund->id;
        }
    }
}
