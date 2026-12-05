<?php

namespace App\Http\Controllers;

use App\Models\MemberPledge;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class MemberCampaignStatementController extends Controller
{
    public function __invoke(MemberPledge $pledge): Response
    {
        abort_unless(auth()->user()?->can('pledges.view'), 403);

        $pledge->load([
            'member',
            'campaign',
            'payments' => fn ($q) => $q->orderBy('paid_on')->orderBy('created_at'),
            'payments.paymentMethod',
        ]);

        $logoPath = public_path('assets/images/logo.png');
        $logo = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath))
            : null;

        $payments = $pledge->payments;
        $totalPaid = (float) $payments->filter(fn ($p) => ! $p->isVoided())->sum('amount');
        $totalPledged = (float) $pledge->pledged_amount;
        $outstanding = max(0, round($totalPledged - $totalPaid, 2));

        $pdf = Pdf::loadView('reports.member-campaign-statement', [
            'pledge' => $pledge,
            'payments' => $payments,
            'totalPaid' => $totalPaid,
            'totalPledged' => $totalPledged,
            'outstanding' => $outstanding,
            'logo' => $logo,
        ])->setPaper('a4', 'portrait');

        $fileName = 'Pledge-Statement-'.Str::slug($pledge->member?->name ?? 'member').'-'.now()->format('Ymd').'.pdf';

        return $pdf->download($fileName);
    }
}
