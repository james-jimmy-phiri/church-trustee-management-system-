<?php

namespace App\Models;

use App\Enums\MaintenanceStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMaintenanceLog extends Model
{
    use HasUlids;

    protected $fillable = [
        'inventory_item_id',
        'issue',
        'reported_on',
        'status',
        'cost',
        'expense_id',
        'resolution_notes',
        'reported_by',
    ];

    protected function casts(): array
    {
        return [
            'reported_on' => 'date',
            'status' => MaintenanceStatus::class,
            'cost' => 'decimal:2',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
