<?php

namespace App\Services;

use App\Enums\FundTransactionDirection;
use App\Enums\FundType;
use App\Exceptions\InsufficientFundBalanceException;
use App\Models\Fund;
use App\Models\FundTransaction;
use App\Models\FundTransfer;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LedgerService
{
    public function __construct(private PeriodService $periods) {}

    public function credit(Fund $fund, string $amount, CarbonInterface $date, Model $source, ?string $reason = null): FundTransaction
    {
        return $this->write($fund, FundTransactionDirection::Credit, $amount, $date, $source, $reason);
    }

    public function debit(Fund $fund, string $amount, CarbonInterface $date, Model $source, ?string $reason = null, bool $allowOverdraft = false): FundTransaction
    {
        if (! $allowOverdraft && ((float) $fund->balance() - (float) $amount) < -0.001) {
            throw new InsufficientFundBalanceException(
                "{$fund->name} does not have enough balance for this expense."
            );
        }

        return $this->write($fund, FundTransactionDirection::Debit, $amount, $date, $source, $reason);
    }

    public function reverseFor(Model $source, string $reason): void
    {
        $entries = FundTransaction::query()
            ->where('source_type', $source->getMorphClass())
            ->where('source_id', $source->getKey())
            ->whereNull('reverses_id')
            ->get();

        foreach ($entries as $entry) {
            $alreadyReversed = FundTransaction::query()->where('reverses_id', $entry->id)->exists();
            if ($alreadyReversed) {
                continue;
            }

            $opposite = $entry->direction === FundTransactionDirection::Credit
                ? FundTransactionDirection::Debit
                : FundTransactionDirection::Credit;

            $this->write(
                $entry->fund()->withoutGlobalScopes()->first(),
                $opposite,
                (string) $entry->amount,
                $entry->txn_date,
                $source,
                $reason,
                $entry->id,
            );
        }
    }

    public function transfer(FundTransfer $transfer, bool $allowOverdraft = false): void
    {
        DB::transaction(function () use ($transfer, $allowOverdraft) {
            $this->debit(
                $transfer->fromFund,
                (string) $transfer->amount,
                $transfer->transferred_on,
                $transfer,
                $transfer->reason,
                $allowOverdraft,
            );
            $this->credit(
                $transfer->toFund,
                (string) $transfer->amount,
                $transfer->transferred_on,
                $transfer,
                $transfer->reason,
            );
        });
    }

    private function write(
        Fund $fund,
        FundTransactionDirection $direction,
        string $amount,
        CarbonInterface $date,
        Model $source,
        ?string $reason = null,
        ?string $reversesId = null,
    ): FundTransaction {
        if ((float) $amount <= 0) {
            throw new InvalidArgumentException('Amount must be greater than zero.');
        }

        $this->periods->ensureOpen($date);
        $this->assertTitheAccess($fund);

        return FundTransaction::query()->create([
            'fund_id' => $fund->id,
            'direction' => $direction,
            'amount' => $amount,
            'txn_date' => $date->toDateString(),
            'source_type' => $source->getMorphClass(),
            'source_id' => (string) $source->getKey(),
            'reverses_id' => $reversesId,
            'reason' => $reason,
            'created_by' => Auth::id(),
            'created_at' => now(),
        ]);
    }

    private function assertTitheAccess(Fund $fund): void
    {
        if ($fund->type !== FundType::Tithe) {
            return;
        }

        $user = Auth::user();
        if ($user && ! $user->can('tithes.manage') && ! $user->can('tithes.view')) {
            throw new InvalidArgumentException('Tithe fund is restricted to the pastor.');
        }
    }
}
