<?php

namespace App\Policies;

use App\Models\User;

class FundPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('funds.view');
    }

    public function view(User $user): bool
    {
        return $user->can('funds.view');
    }

    public function create(User $user): bool
    {
        return $user->can('funds.manage');
    }

    public function update(User $user): bool
    {
        return $user->can('funds.manage');
    }

    public function delete(): bool
    {
        return false;
    }
}
