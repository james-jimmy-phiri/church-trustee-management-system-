<?php

namespace App\Observers;

use App\Models\PledgePayment;
use App\Services\LedgerService;
use App\Services\ReceiptNumberService;
use Illuminate\Support\Facades\Auth;

class PledgePaymentObserver
{
    public function __construct(
        private LedgerService $ledger,
        private ReceiptNumberService $receipts,
    ) {}

    public function creating(PledgePayment $payment): void
    {
        $payment->created_by ??= Auth::id();
        $payment->receipt_number ??= $this->receipts->next(config('church.receipt_prefix'));
    }

    public function created(PledgePayment $payment): void
    {
        $campaign = $payment->memberPledge->campaign;
        $this->ledger->credit(
            $campaign->fund,
            (string) $payment->amount,
            $payment->paid_on,
            $payment,
            'Pledge payment '.$payment->receipt_number,
        );
    }
}
