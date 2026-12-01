<?php

namespace App\Models;

use App\Enums\InventoryCondition;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class InventoryItem extends Model
{
    use HasUlids, LogsActivity, SoftDeletes;

    protected $fillable = [
        'tag',
        'name',
        'inventory_category_id',
        'quantity',
        'serial_number',
        'purchased_on',
        'purchase_cost',
        'condition',
        'location',
        'custodian_id',
        'photo_path',
        'notes',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'purchased_on' => 'date',
            'purchase_cost' => 'decimal:2',
            'condition' => InventoryCondition::class,
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(InventoryCategory::class, 'inventory_category_id');
    }

    public function custodian(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'custodian_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function custodyLogs(): HasMany
    {
        return $this->hasMany(InventoryCustodyLog::class);
    }

    public function maintenanceLogs(): HasMany
    {
        return $this->hasMany(InventoryMaintenanceLog::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty();
    }
}
