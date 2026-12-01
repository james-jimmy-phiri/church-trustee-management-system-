<?php

namespace App\Models;

use App\Enums\FundTransactionDirection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

class FundTransaction extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $fillable = [
        'fund_id',
        'direction',
        'amount',
        'txn_date',
        'source_type',
        'source_id',
        'reverses_id',
        'reason',
        'created_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'direction' => FundTransactionDirection::class,
            'amount' => 'decimal:2',
            'txn_date' => 'date',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Fund ledger rows cannot be updated. Void and reverse instead.');
        });

        static::deleting(function (): void {
            throw new LogicException('Fund ledger rows cannot be deleted.');
        });
    }

    public function fund(): BelongsTo
    {
        return $this->belongsTo(Fund::class);
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_id');
    }
}
