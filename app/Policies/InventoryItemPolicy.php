<?php

namespace App\Policies;

use App\Policies\Concerns\AuthorizesModule;

class InventoryItemPolicy
{
    use AuthorizesModule;

    protected function prefix(): string
    {
        return 'inventory';
    }
}
