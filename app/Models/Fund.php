<?php

namespace App\Models;

use App\Enums\FundType;
use App\Models\Scopes\HideTitheFunds;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[ScopedBy(HideTitheFunds::class)]
class Fund extends Model
{
    protected $fillable = [
        'name',
        'type',
        'is_restricted',
        'is_active',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'type' => FundType::class,
            'is_restricted' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(FundTransaction::class);
    }

    public function pledgeCampaign(): HasOne
    {
        return $this->hasOne(PledgeCampaign::class);
    }

    public function balance(): string
    {
        $credits = (float) $this->transactions()->where('direction', 'credit')->sum('amount');
        $debits = (float) $this->transactions()->where('direction', 'debit')->sum('amount');

        return number_format($credits - $debits, 2, '.', '');
    }

    /**
     * Compute balances for many funds in a single query.
     *
     * @param  array<int, string>  $fundIds
     * @return array<string, float>
     */
    public static function balanceMap(array $fundIds): array
    {
        if ($fundIds === []) {
            return [];
        }

        return FundTransaction::query()
            ->whereIn('fund_id', $fundIds)
            ->selectRaw("fund_id, SUM(CASE WHEN direction = 'credit' THEN amount ELSE -amount END) AS balance")
            ->groupBy('fund_id')
            ->pluck('balance', 'fund_id')
            ->map(fn ($balance) => (float) $balance)
            ->all();
    }

    /**
     * Count transactions for many funds in a single query.
     *
     * @param  array<int, string>  $fundIds
     * @return array<string, int>
     */
    public static function transactionCounts(array $fundIds): array
    {
        if ($fundIds === []) {
            return [];
        }

        return FundTransaction::query()
            ->whereIn('fund_id', $fundIds)
            ->selectRaw('fund_id, COUNT(*) AS aggregate')
            ->groupBy('fund_id')
            ->pluck('aggregate', 'fund_id')
            ->map(fn ($count) => (int) $count)
            ->all();
    }

    public function isTithe(): bool
    {
        return $this->type === FundType::Tithe;
    }
}
