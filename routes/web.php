<?php

use App\Http\Controllers\AccountingPeriodController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FundController;
use App\Http\Controllers\FundTransferController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberPledgeStatementController;
use App\Http\Controllers\MemberCampaignStatementController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OfferingController;
use App\Http\Controllers\PledgeController;
use App\Http\Controllers\PledgePaymentReceiptController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TitheController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/dashboard'));
Route::redirect('/admin', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware(['auth', 'password.changed'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/change-password', [ChangePasswordController::class, 'edit'])->name('password.edit');
    Route::put('/change-password', [ChangePasswordController::class, 'update'])->name('password.update');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/notifications/read', [NotificationController::class, 'markAllRead']);

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar'])->name('profile.avatar.remove');

    // Offerings
    Route::get('/offerings', [OfferingController::class, 'index'])->name('offerings.index');
    Route::post('/offerings', [OfferingController::class, 'store'])->name('offerings.store');

    // Pledges
    Route::get('/pledges', [PledgeController::class, 'index'])->name('pledges.index');
    Route::post('/pledges', [PledgeController::class, 'storeCampaign'])->name('pledges.store');
    Route::get('/pledges/{campaign}', [PledgeController::class, 'show'])->name('pledges.show');
    Route::put('/pledges/{campaign}', [PledgeController::class, 'updateCampaign'])->name('pledges.update');
    Route::post('/pledges/{campaign}/void', [PledgeController::class, 'voidCampaign'])->name('pledges.void');
    Route::post('/pledges/{campaign}/commitments', [PledgeController::class, 'storeCommitment'])->name('pledges.commitments.store');
    Route::post('/commitments/{pledge}/void', [PledgeController::class, 'voidCommitment'])->name('commitments.void');
    Route::get('/commitments/{pledge}/statement', MemberCampaignStatementController::class)->name('commitments.statement');
    Route::post('/commitments/{pledge}/payments', [PledgeController::class, 'storePayment'])->name('commitments.payments.store');
    Route::post('/pledge-payments/{payment}/void', [PledgeController::class, 'voidPayment'])->name('pledge-payments.void');
    Route::get('/pledge-payments/{payment}/receipt', PledgePaymentReceiptController::class)->name('pledge-payments.receipt');

    // Expenses
    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::post('/expenses/{expense}/approve', [ExpenseController::class, 'approve'])->name('expenses.approve');
    Route::post('/expenses/{expense}/reject', [ExpenseController::class, 'reject'])->name('expenses.reject');
    Route::post('/expenses/{expense}/void', [ExpenseController::class, 'void'])->name('expenses.void');

    // Funds & Transfers
    Route::get('/funds', [FundController::class, 'index'])->name('funds.index');
    Route::post('/funds', [FundController::class, 'store'])->name('funds.store');
    Route::get('/funds/{fund}', [FundController::class, 'show'])->name('funds.show');
    Route::get('/transfers', [FundTransferController::class, 'index'])->name('transfers.index');
    Route::post('/transfers', [FundTransferController::class, 'store'])->name('transfers.store');
    Route::post('/transfers/{transfer}/approve', [FundTransferController::class, 'approve'])->name('transfers.approve');

    // Members
    Route::get('/members', [MemberController::class, 'index'])->name('members.index');
    Route::post('/members', [MemberController::class, 'store'])->name('members.store');
    Route::put('/members/{member}', [MemberController::class, 'update'])->name('members.update');
    Route::get('/members/{member}/pledge-statement', MemberPledgeStatementController::class)->name('members.pledge-statement');

    // Pastor-only Tithing
    Route::get('/tithes', [TitheController::class, 'index'])->name('tithes.index');
    Route::post('/tithes', [TitheController::class, 'store'])->name('tithes.store');
    Route::post('/tithes/{tithe}/void', [TitheController::class, 'voidTithe'])->name('tithes.void');
    Route::post('/tithe-expenses', [TitheController::class, 'storeExpense'])->name('tithe-expenses.store');
    Route::post('/tithe-expenses/{titheExpense}/void', [TitheController::class, 'voidExpense'])->name('tithe-expenses.void');

    // Inventory & Stock-Take
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::get('/inventory/{item}', [InventoryController::class, 'show'])->name('inventory.show');
    Route::put('/inventory/{item}', [InventoryController::class, 'update'])->name('inventory.update');
    Route::post('/inventory/{item}/maintenance', [InventoryController::class, 'storeMaintenance'])->name('inventory.maintenance.store');
    Route::put('/maintenance/{log}', [InventoryController::class, 'updateMaintenance'])->name('maintenance.update');
    Route::get('/stock-take', [InventoryController::class, 'stockTake'])->name('stock-take.index');
    Route::post('/stock-take', [InventoryController::class, 'storeStockTake'])->name('stock-take.store');

    // Reports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
    Route::get('/reports/csv', [ReportController::class, 'csv'])->name('reports.csv');

    // Administration & System
    Route::get('/periods', [AccountingPeriodController::class, 'index'])->name('periods.index');
    Route::post('/periods/{period}/close', [AccountingPeriodController::class, 'close'])->name('periods.close');
    Route::post('/periods/{period}/unlock', [AccountingPeriodController::class, 'unlock'])->name('periods.unlock');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::post('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');

    Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');
    Route::get('/audit-log/pdf', [AuditLogController::class, 'pdf'])->name('audit-log.pdf');
    Route::get('/audit-log/csv', [AuditLogController::class, 'csv'])->name('audit-log.csv');

    Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
    Route::post('/backups', [BackupController::class, 'store'])->name('backups.store');
    Route::post('/backups/clean', [BackupController::class, 'clean'])->name('backups.clean');
    Route::post('/backups/verify', [BackupController::class, 'verify'])->name('backups.verify');
    Route::get('/backups/download', [BackupController::class, 'download'])->name('backups.download');
});
