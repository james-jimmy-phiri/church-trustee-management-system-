<?php

namespace App\Http\Controllers;

use App\Models\PledgePayment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class PledgePaymentReceiptController extends Controller
{
    public function __invoke(PledgePayment $payment): Response
    {
        abort_unless(auth()->user()?->can('pledges.view'), 403);

        $payment->load(['memberPledge.member', 'memberPledge.campaign', 'paymentMethod']);

        return Pdf::loadView('receipts.pledge-payment', compact('payment'))
            ->download($payment->receipt_number.'.pdf');
    }
}
