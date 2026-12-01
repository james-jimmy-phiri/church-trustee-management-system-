<?php

namespace App\Policies;

use App\Policies\Concerns\AuthorizesModule;

class PledgePaymentPolicy
{
    use AuthorizesModule;

    protected function prefix(): string
    {
        return 'pledges';
    }
}
