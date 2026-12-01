<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryStocktake extends Model
{
    use HasUlids;

    protected $fillable = [
        'taken_on',
        'notes',
        'taken_by',
    ];

    protected function casts(): array
    {
        return [
            'taken_on' => 'date',
        ];
    }

    public function takenByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'taken_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InventoryStocktakeLine::class);
    }
}
