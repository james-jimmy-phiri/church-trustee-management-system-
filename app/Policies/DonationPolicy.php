<?php

namespace App\Policies;

use App\Policies\Concerns\AuthorizesModule;

class DonationPolicy
{
    use AuthorizesModule;

    protected function prefix(): string
    {
        return 'donations';
    }
}
