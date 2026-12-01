<?php

namespace App\Services;

use App\Enums\ExpenseStatus;
use App\Models\Concerns\Voidable;
use App\Models\Expense;
use App\Models\PledgePayment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class VoidRecordService
{
    public function __construct(private LedgerService $ledger) {}

    public function void(Model $record, string $reason): Model
    {
        if ($reason === '') {
            throw new InvalidArgumentException('A reason is required to void a record.');
        }

        if (! in_array(Voidable::class, class_uses_recursive($record), true)) {
            throw new InvalidArgumentException('This record cannot be voided.');
        }

        if ($record->isVoided()) {
            throw new InvalidArgumentException('This record is already voided.');
        }

        return DB::transaction(function () use ($record, $reason) {
            $record->markVoided($reason);

            if ($record instanceof Expense) {
                $record->update(['status' => ExpenseStatus::Voided]);
            }

            if ($record instanceof PledgePayment) {
                $record->refresh();
            }

            $this->ledger->reverseFor($record, $reason);

            return $record;
        });
    }
}
