<?php

namespace App\Policies;

use App\Policies\Concerns\AuthorizesModule;

class MemberPolicy
{
    use AuthorizesModule;

    protected function prefix(): string
    {
        return 'members';
    }
}
