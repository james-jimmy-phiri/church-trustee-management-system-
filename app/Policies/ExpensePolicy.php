<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;
use App\Policies\Concerns\AuthorizesModule;

class ExpensePolicy
{
    use AuthorizesModule;

    protected function prefix(): string
    {
        return 'expenses';
    }

    public function approve(User $user, Expense $expense): bool
    {
        return $user->can('expenses.approve') && $expense->created_by !== $user->id;
    }
}
