<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class MemberPledgeStatementController extends Controller
{
    public function __invoke(Member $member): Response
    {
        abort_unless(
            auth()->user()?->can('pledges.view') || auth()->user()?->can('members.view'),
            403
        );

        $member->load([
            'pledges.campaign',
            'pledges.payments' => fn ($query) => $query->whereNull('voided_at')->orderBy('paid_on', 'desc'),
            'pledges.payments.paymentMethod',
        ]);

        $churchName = config('church.name', 'Eagles Nest');
        $currency = config('church.currency', 'MWK');

        $totalPledged = $member->pledges->whereNull('voided_at')->sum('pledged_amount');
        $totalPaid = $member->pledges->whereNull('voided_at')->sum(fn ($p) => (float) $p->totalPaid());
        $totalOutstanding = max(0, $totalPledged - $totalPaid);

        $pdf = Pdf::loadView('reports.member-pledge-statement', compact(
            'member',
            'churchName',
            'currency',
            'totalPledged',
            'totalPaid',
            'totalOutstanding'
        ));

        $fileName = 'Pledge-Statement-'.Str::slug($member->name).'-'.now()->format('Ymd').'.pdf';

        return $pdf->download($fileName);
    }
}
