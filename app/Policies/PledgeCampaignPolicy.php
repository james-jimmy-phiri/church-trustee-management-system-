<?php

namespace App\Policies;

use App\Policies\Concerns\AuthorizesModule;

class PledgeCampaignPolicy
{
    use AuthorizesModule;

    protected function prefix(): string
    {
        return 'pledges';
    }
}
