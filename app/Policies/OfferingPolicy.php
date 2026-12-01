<?php

namespace App\Policies;

use App\Policies\Concerns\AuthorizesModule;

class OfferingPolicy
{
    use AuthorizesModule;

    protected function prefix(): string
    {
        return 'offerings';
    }
}
