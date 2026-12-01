<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\AuthorizesModule;

class TitheExpensePolicy
{
    use AuthorizesModule;

    protected function prefix(): string
    {
        return 'tithes';
    }

    public function create(User $user): bool
    {
        return $user->can('tithes.manage');
    }
}
