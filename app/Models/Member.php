<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Member extends Model
{
    use HasUlids, LogsActivity, SoftDeletes;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'is_guest',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_guest' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function pledges(): HasMany
    {
        return $this->hasMany(MemberPledge::class);
    }

    public function custodialItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class, 'custodian_id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty();
    }
}
