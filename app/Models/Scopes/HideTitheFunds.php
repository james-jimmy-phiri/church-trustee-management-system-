<?php

namespace App\Models\Scopes;

use App\Enums\FundType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class HideTitheFunds implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = auth()->user();

        if ($user && $user->can('tithes.view')) {
            return;
        }

        $builder->where('type', '!=', FundType::Tithe->value);
    }
}
