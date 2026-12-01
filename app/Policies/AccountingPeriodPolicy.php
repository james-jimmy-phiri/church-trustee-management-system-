<?php

namespace App\Policies;

use App\Models\User;

class AccountingPeriodPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('periods.close') || $user->can('periods.unlock') || $user->can('funds.view');
    }

    public function update(User $user): bool
    {
        return $user->can('periods.close') || $user->can('periods.unlock');
    }
}
