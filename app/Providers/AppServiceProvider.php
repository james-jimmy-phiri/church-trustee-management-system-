<?php

namespace App\Providers;

use App\Models\Donation;
use App\Models\Expense;
use App\Models\FundTransfer;
use App\Models\InventoryItem;
use App\Models\Member;
use App\Models\MemberPledge;
use App\Models\Offering;
use App\Models\PledgeCampaign;
use App\Models\PledgePayment;
use App\Models\Tithe;
use App\Models\TitheExpense;
use App\Models\User;
use App\Observers\DonationObserver;
use App\Observers\InventoryItemObserver;
use App\Observers\OfferingObserver;
use App\Observers\PledgeCampaignObserver;
use App\Observers\PledgePaymentObserver;
use App\Observers\TitheExpenseObserver;
use App\Observers\TitheObserver;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Relation::enforceMorphMap([
            'offering' => Offering::class,
            'donation' => Donation::class,
            'pledge_campaign' => PledgeCampaign::class,
            'member_pledge' => MemberPledge::class,
            'pledge_payment' => PledgePayment::class,
            'expense' => Expense::class,
            'tithe' => Tithe::class,
            'tithe_expense' => TitheExpense::class,
            'fund_transfer' => FundTransfer::class,
            'member' => Member::class,
            'inventory_item' => InventoryItem::class,
            'user' => User::class,
        ]);

        Offering::observe(OfferingObserver::class);
        Donation::observe(DonationObserver::class);
        PledgeCampaign::observe(PledgeCampaignObserver::class);
        PledgePayment::observe(PledgePaymentObserver::class);
        Tithe::observe(TitheObserver::class);
        TitheExpense::observe(TitheExpenseObserver::class);
        InventoryItem::observe(InventoryItemObserver::class);

        Event::listen(Login::class, function (Login $event): void {
            activity()->causedBy($event->user)->withProperties([
                'ip' => request()->ip(),
            ])->log('login');
        });

        Event::listen(Failed::class, function (Failed $event): void {
            activity()->withProperties([
                'email' => $event->credentials['email'] ?? null,
                'ip' => request()->ip(),
            ])->log('failed_login');
        });

        Gate::define('view-tithing', fn (User $user) => $user->can('tithes.view'));
    }
}
