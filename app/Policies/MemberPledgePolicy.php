<?php

namespace App\Policies;

use App\Policies\Concerns\AuthorizesModule;

class MemberPledgePolicy
{
    use AuthorizesModule;

    protected function prefix(): string
    {
        return 'pledges';
    }
}
