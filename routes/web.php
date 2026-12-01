<?php

use App\Http\Controllers\MemberPledgeStatementController;
use App\Http\Controllers\PledgePaymentReceiptController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/pledge-payments/{payment}/receipt', PledgePaymentReceiptController::class)
        ->name('pledge-payments.receipt');

    Route::get('/members/{member}/pledge-statement', MemberPledgeStatementController::class)
        ->name('members.pledge-statement');
});
