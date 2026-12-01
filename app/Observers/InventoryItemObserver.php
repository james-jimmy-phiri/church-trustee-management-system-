<?php

namespace App\Observers;

use App\Models\InventoryCustodyLog;
use App\Models\InventoryItem;
use Illuminate\Support\Facades\Auth;

class InventoryItemObserver
{
    public function creating(InventoryItem $item): void
    {
        $item->created_by ??= Auth::id();
    }

    public function created(InventoryItem $item): void
    {
        if ($item->custodian_id) {
            InventoryCustodyLog::query()->create([
                'inventory_item_id' => $item->id,
                'to_member_id' => $item->custodian_id,
                'handed_over_on' => now()->toDateString(),
                'notes' => 'Initial assignment',
                'recorded_by' => Auth::id(),
            ]);
        }
    }

    public function updated(InventoryItem $item): void
    {
        if ($item->wasChanged('custodian_id')) {
            InventoryCustodyLog::query()->create([
                'inventory_item_id' => $item->id,
                'from_member_id' => $item->getOriginal('custodian_id'),
                'to_member_id' => $item->custodian_id,
                'handed_over_on' => now()->toDateString(),
                'notes' => 'Custodian updated',
                'recorded_by' => Auth::id(),
            ]);
        }
    }
}
