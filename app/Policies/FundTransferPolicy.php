<?php

namespace App\Policies;

use App\Models\User;

class FundTransferPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('funds.view');
    }

    public function create(User $user): bool
    {
        return $user->can('expenses.create') || $user->can('funds.manage');
    }

    public function update(User $user): bool
    {
        return $user->can('expenses.approve');
    }
}
