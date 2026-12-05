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

        $payment->load(['memberPledge.member', 'memberPledge.campaign', 'paymentMethod', 'createdBy']);

        $logoPath = public_path('assets/images/logo.png');
        $logo = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath))
            : null;

        return Pdf::loadView('receipts.pledge-payment', compact('payment', 'logo'))
            ->setPaper('a5', 'portrait')
            ->download($payment->receipt_number.'.pdf');
    }
}
