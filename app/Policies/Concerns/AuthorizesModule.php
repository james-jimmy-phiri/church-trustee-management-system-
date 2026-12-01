<?php

namespace App\Policies\Concerns;

use App\Models\User;

trait AuthorizesModule
{
    abstract protected function prefix(): string;

    public function viewAny(User $user): bool
    {
        return $user->can($this->prefix().'.view');
    }

    public function view(User $user, $model): bool
    {
        return $user->can($this->prefix().'.view');
    }

    public function create(User $user): bool
    {
        return $user->can($this->prefix().'.create') || $user->can($this->prefix().'.manage');
    }

    public function update(User $user, $model): bool
    {
        if (method_exists($model, 'isVoided') && $model->isVoided()) {
            return false;
        }

        return $user->can($this->prefix().'.create') || $user->can($this->prefix().'.manage');
    }

    public function delete(User $user, $model): bool
    {
        return false;
    }

    public function void(User $user, $model): bool
    {
        return $user->can($this->prefix().'.void') || $user->can($this->prefix().'.manage');
    }
}
