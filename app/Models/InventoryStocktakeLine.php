<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryStocktakeLine extends Model
{
    use HasUlids;

    protected $fillable = [
        'inventory_stocktake_id',
        'inventory_item_id',
        'result',
        'notes',
    ];

    public function stocktake(): BelongsTo
    {
        return $this->belongsTo(InventoryStocktake::class, 'inventory_stocktake_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }
}
