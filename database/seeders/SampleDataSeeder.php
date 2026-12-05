<?php

namespace Database\Seeders;

use App\Enums\AccountingPeriodStatus;
use App\Enums\FundType;
use App\Enums\InventoryCondition;
use App\Enums\MaintenanceStatus;
use App\Enums\OfferingType;
use App\Enums\PledgeCampaignStatus;
use App\Enums\SundaySchoolClass;
use App\Exceptions\ClosedPeriodException;
use App\Models\AccountingPeriod;
use App\Models\ChurchService;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Fund;
use App\Models\FundTransfer;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryMaintenanceLog;
use App\Models\InventoryStocktake;
use App\Models\Member;
use App\Models\MemberPledge;
use App\Models\Offering;
use App\Models\PaymentMethod;
use App\Models\PledgeCampaign;
use App\Models\PledgePayment;
use App\Models\Tithe;
use App\Models\TitheExpense;
use App\Models\User;
use App\Services\ExpenseWorkflowService;
use App\Services\LedgerService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        if (Member::query()->exists()) {
            $this->command?->warn('Sample data already seeded — skipping.');

            return;
        }

        $trustee = User::query()->where('email', 'trustee@eaglesnest.test')->first()
            ?? User::query()->first();
        $pastor = User::query()->where('email', 'pastor@eaglesnest.test')->first()
            ?? $trustee;

        $this->seedMembers($trustee);
        $this->seedOfferings($trustee);
        $this->seedPledges($trustee);
        $this->seedExpenses($trustee, $pastor);
        $this->seedTithes($pastor);
        $this->seedTransfers($trustee, $pastor);
        $this->seedInventory($trustee);
        $this->seedPeriods();
    }

    private function seedMembers(?User $user): void
    {
        $members = [
            ['name' => 'Grace Banda', 'phone' => '+265 999 100 201', 'email' => 'grace@example.com', 'notes' => 'Usher'],
            ['name' => 'Peter Mwale', 'phone' => '+265 999 100 202', 'email' => 'peter@example.com', 'notes' => 'Choir'],
            ['name' => 'Mary Phiri', 'phone' => '+265 999 100 203', 'email' => null, 'is_guest' => true, 'notes' => 'Visitor since March'],
            ['name' => 'John Gondwe', 'phone' => '+265 999 100 204', 'email' => 'john@example.com'],
            ['name' => 'Esther Nkhoma', 'phone' => '+265 999 100 205', 'email' => 'esther@example.com', 'notes' => 'Sunday school teacher'],
            ['name' => 'Daniel Tembo', 'phone' => '+265 999 100 206', 'email' => null],
            ['name' => 'Ruth Chirwa', 'phone' => '+265 999 100 207', 'email' => 'ruth@example.com'],
            ['name' => 'Samuel Zulu', 'phone' => '+265 999 100 208', 'email' => null, 'is_guest' => true],
        ];

        foreach ($members as $data) {
            Member::query()->create($data);
        }
    }

    private function seedOfferings(?User $user): void
    {
        Auth::login($user);

        $services = ChurchService::query()->get();
        $first = $services->firstWhere('code', 'first');
        $second = $services->firstWhere('code', 'second');
        $midweek = $services->firstWhere('code', 'midweek');

        // Church service offerings for the last 8 Sundays + midweek services
        for ($i = 8; $i >= 1; $i--) {
            $sunday = now()->subWeeks($i)->startOfWeek(Carbon::SUNDAY)->addDay();
            if ($sunday->isFuture()) {
                continue;
            }

            $this->guarded(fn () => Offering::query()->create([
                'type' => OfferingType::ChurchService,
                'service_date' => $sunday->toDateString(),
                'church_service_id' => $first?->id,
                'amount' => random_int(30, 90) * 1000,
            ]));

            if ($i <= 4) {
                $this->guarded(fn () => Offering::query()->create([
                    'type' => OfferingType::ChurchService,
                    'service_date' => $sunday->copy()->addHours(2)->toDateString(),
                    'church_service_id' => $second?->id,
                    'amount' => random_int(15, 50) * 1000,
                ]));
            }
        }

        // Midweek services
        for ($i = 4; $i >= 1; $i--) {
            $wednesday = now()->subWeeks($i)->startOfWeek()->addDays(2);
            if ($wednesday->isFuture()) {
                continue;
            }

            $this->guarded(fn () => Offering::query()->create([
                'type' => OfferingType::ChurchService,
                'service_date' => $wednesday->toDateString(),
                'church_service_id' => $midweek?->id,
                'amount' => random_int(10, 40) * 1000,
                'description' => 'Midweek service offering',
            ]));
        }

        // Sunday school offerings
        for ($i = 6; $i >= 1; $i--) {
            $sunday = now()->subWeeks($i)->startOfWeek(Carbon::SUNDAY)->addDay();
            if ($sunday->isFuture()) {
                continue;
            }

            foreach ([SundaySchoolClass::Kids, SundaySchoolClass::Teenagers, SundaySchoolClass::Adults] as $class) {
                $this->guarded(fn () => Offering::query()->create([
                    'type' => OfferingType::SundaySchool,
                    'service_date' => $sunday->toDateString(),
                    'sunday_school_class' => $class,
                    'amount' => random_int(3, 15) * 1000,
                ]));
            }
        }
    }

    private function seedPledges(?User $user): void
    {
        Auth::login($user);

        $campaigns = [
            [
                'name' => 'Sanctuary Renovation',
                'category' => 'Building',
                'description' => 'Renovation of the main sanctuary roof and pews.',
                'opened_on' => now()->subMonths(2)->toDateString(),
                'due_on' => now()->addMonths(2)->toDateString(),
                'target_amount' => 2_500_000,
                'status' => PledgeCampaignStatus::Open,
            ],
            [
                'name' => 'Sound & Media Equipment',
                'category' => 'Ministry',
                'description' => 'New sound system and projector for services.',
                'opened_on' => now()->subMonth()->toDateString(),
                'due_on' => now()->subWeeks(2)->toDateString(),
                'target_amount' => 800_000,
                'status' => PledgeCampaignStatus::Open,
            ],
            [
                'name' => 'Kids Ministry Kit',
                'category' => 'Ministry',
                'description' => 'Toys, crafts and materials for Sunday school.',
                'opened_on' => now()->subMonths(5)->toDateString(),
                'due_on' => now()->subMonth()->toDateString(),
                'target_amount' => 300_000,
                'status' => PledgeCampaignStatus::Completed,
            ],
        ];

        $members = Member::query()->get();
        $methods = PaymentMethod::query()->where('is_active', true)->get();

        foreach ($campaigns as $campaignData) {
            $campaign = PledgeCampaign::query()->create($campaignData);

            // Assign pledges from a rotating subset of members
            $pledgers = $members->random(min(5, $members->count()));
            foreach ($pledgers as $member) {
                $pledge = MemberPledge::query()->create([
                    'pledge_campaign_id' => $campaign->id,
                    'member_id' => $member->id,
                    'pledged_amount' => random_int(20, 100) * 1000,
                    'notes' => fake()->optional(0.4)->sentence(),
                ]);

                // Record 1-2 partial payments against each pledge
                $payments = random_int(1, 2);
                for ($p = 0; $p < $payments; $p++) {
                    $paidOn = $campaign->opened_on->copy()->addDays(random_int(7, 45));
                    if ($paidOn->isFuture()) {
                        $paidOn = now()->subDays(random_int(1, 20));
                    }

                    $this->guarded(fn () => PledgePayment::query()->create([
                        'member_pledge_id' => $pledge->id,
                        'paid_on' => $paidOn->toDateString(),
                        'amount' => random_int(10, 40) * 1000,
                        'payment_method_id' => $methods->random()?->id,
                        'reference' => fake()->optional(0.5)->numerify('REF-#####'),
                    ]));
                }
            }
        }
    }

    private function seedExpenses(?User $trustee, ?User $pastor): void
    {
        Auth::login($trustee);

        $fund = Fund::query()->where('type', FundType::General)->first();
        $otherFund = Fund::query()->where('type', FundType::Other)->first();
        $categories = ExpenseCategory::query()->get();
        $workflow = app(ExpenseWorkflowService::class);

        $expenses = [
            ['desc' => 'Church programme printing', 'amount' => 45_000, 'fund' => $fund, 'cat' => 'Ministry', 'supplier' => 'Eagles Print Shop', 'date' => now()->subDays(35)],
            ['desc' => 'Generator fuel for services', 'amount' => 120_000, 'fund' => $fund, 'cat' => 'Utilities', 'supplier' => 'Total Energies', 'date' => now()->subDays(28)],
            ['desc' => 'Pulpit microphone replacement', 'amount' => 350_000, 'fund' => $fund, 'cat' => 'Supplies', 'supplier' => 'Audio World Ltd', 'date' => now()->subDays(21)],
            ['desc' => 'Transport refund — funeral support', 'amount' => 60_000, 'fund' => $fund, 'cat' => 'Transport', 'date' => now()->subDays(14)],
            ['desc' => 'Sunday school materials', 'amount' => 85_000, 'fund' => $otherFund, 'cat' => 'Ministry', 'source' => 'Sunday school budget allocation', 'date' => now()->subDays(10)],
            ['desc' => 'Sound system upgrade deposit', 'amount' => 450_000, 'fund' => $fund, 'cat' => 'Maintenance', 'supplier' => 'Media Solutions', 'date' => now()->subDays(5)],
        ];

        foreach ($expenses as $e) {
            $expense = Expense::query()->create([
                'expense_date' => $e['date']->toDateString(),
                'fund_id' => $e['fund']?->id,
                'expense_category_id' => $categories->firstWhere('name', $e['cat'])?->id,
                'supplier' => $e['supplier'] ?? null,
                'source_specification' => $e['source'] ?? null,
                'description' => $e['desc'],
                'amount' => $e['amount'],
                'created_by' => $trustee?->id,
            ]);

            $this->guarded(function () use ($expense, $workflow) {
                $workflow->submit($expense->fresh());
            });
        }

        // A larger expense — submit() auto-approves and posts it to the ledger
        $large = Expense::query()->create([
            'expense_date' => now()->subDays(2)->toDateString(),
            'fund_id' => $fund?->id,
            'expense_category_id' => $categories->firstWhere('name', 'Maintenance')?->id,
            'supplier' => 'Generators Ltd',
            'description' => 'Generator service and repair',
            'amount' => 280_000,
            'created_by' => $trustee?->id,
        ]);

        Auth::login($trustee);
        $this->guarded(function () use ($large, $workflow) {
            $workflow->submit($large->fresh());
        });
    }

    private function seedTithes(?User $pastor): void
    {
        Auth::login($pastor);

        $members = Member::query()->where('is_guest', false)->get();
        $methods = PaymentMethod::query()->where('is_active', true)->get();

        for ($i = 6; $i >= 1; $i--) {
            $date = now()->subWeeks($i)->startOfWeek(Carbon::SUNDAY)->addDay();
            if ($date->isFuture()) {
                continue;
            }

            $this->guarded(fn () => Tithe::query()->create([
                'received_on' => $date->toDateString(),
                'amount' => random_int(50, 200) * 1000,
                'member_id' => $members->random()?->id,
                'payment_method_id' => $methods->random()?->id,
                'reference' => fake()->optional(0.4)->numerify('TTL-#####'),
                'notes' => fake()->optional(0.3)->sentence(),
            ]));
        }

        $titheFund = Fund::withoutGlobalScopes()->where('type', FundType::Tithe)->first();
        $categories = [
            ['desc' => 'Pastor transport allowance', 'amount' => 150_000, 'supplier' => 'Taxi rank'],
            ['desc' => 'Tithe welfare contribution', 'amount' => 100_000, 'supplier' => null],
        ];

        foreach ($categories as $e) {
            $this->guarded(fn () => TitheExpense::query()->create([
                'expense_date' => now()->subDays(random_int(5, 30))->toDateString(),
                'fund_id' => $titheFund?->id,
                'description' => $e['desc'],
                'amount' => $e['amount'],
                'supplier' => $e['supplier'],
            ]));
        }
    }

    private function seedTransfers(?User $trustee, ?User $pastor): void
    {
        $general = Fund::query()->where('type', FundType::General)->first();
        $other = Fund::query()->where('type', FundType::Other)->first();

        if (! $general || ! $other) {
            return;
        }

        // Approved transfer
        $transfer = FundTransfer::query()->create([
            'from_fund_id' => $general->id,
            'to_fund_id' => $other->id,
            'amount' => 200_000,
            'transferred_on' => now()->subDays(18)->toDateString(),
            'reason' => 'Allocate funds for Sunday school materials',
            'requested_by' => $trustee?->id,
            'status' => 'pending',
        ]);
        $transfer->update([
            'status' => 'approved',
            'approved_by' => $pastor?->id,
            'approved_at' => now()->subDays(17),
        ]);
        $this->guarded(fn () => app(LedgerService::class)->transfer($transfer->fresh(), true));

        // Second transfer — posted immediately like any other
        $transferTwo = FundTransfer::query()->create([
            'from_fund_id' => $general->id,
            'to_fund_id' => $other->id,
            'amount' => 100_000,
            'transferred_on' => now()->subDays(3)->toDateString(),
            'reason' => 'Top up restricted welfare fund',
            'requested_by' => $trustee?->id,
            'status' => 'approved',
            'approved_by' => $trustee?->id,
            'approved_at' => now()->subDays(3),
        ]);
        $this->guarded(fn () => app(LedgerService::class)->transfer($transferTwo->fresh(), true));
    }

    private function seedInventory(?User $trustee): void
    {
        Auth::login($trustee);

        $categories = InventoryCategory::query()->get();
        $members = Member::query()->where('is_guest', false)->get();

        $items = [
            ['tag' => 'INV-0001', 'name' => 'Yamaha Keyboard', 'cat' => 'Music instruments', 'qty' => 1, 'cost' => 850_000, 'cond' => InventoryCondition::Good, 'loc' => 'Main hall stage', 'custodian' => true],
            ['tag' => 'INV-0002', 'name' => 'Church benches (set of 20)', 'cat' => 'Furniture', 'qty' => 1, 'cost' => 600_000, 'cond' => InventoryCondition::Good, 'loc' => 'Sanctuary'],
            ['tag' => 'INV-0003', 'name' => 'Sound mixer Behringer', 'cat' => 'Electronics', 'qty' => 1, 'cost' => 420_000, 'cond' => InventoryCondition::Fair, 'loc' => 'Sound booth', 'custodian' => true],
            ['tag' => 'INV-0004', 'name' => 'Generator 10kVA', 'cat' => 'Electronics', 'qty' => 1, 'serial' => 'GEN-2024-0117', 'cost' => 1_800_000, 'cond' => InventoryCondition::Good, 'loc' => 'Generator room', 'custodian' => true],
            ['tag' => 'INV-0005', 'name' => 'Folding chairs', 'cat' => 'Furniture', 'qty' => 50, 'cost' => 250_000, 'cond' => InventoryCondition::Good, 'loc' => 'Store room'],
            ['tag' => 'INV-0006', 'name' => 'Kitchen utensils set', 'cat' => 'Kitchen', 'qty' => 3, 'cost' => 90_000, 'cond' => InventoryCondition::Excellent, 'loc' => 'Kitchen'],
            ['tag' => 'INV-0007', 'name' => 'Projector Epson', 'cat' => 'Electronics', 'qty' => 1, 'serial' => 'EP-88231', 'cost' => 780_000, 'cond' => InventoryCondition::Poor, 'loc' => 'Main hall'],
            ['tag' => 'INV-0008', 'name' => 'Parish vehicle (Toyota Hilux)', 'cat' => 'Vehicles', 'qty' => 1, 'serial' => 'TBA 4421 Q', 'cost' => 45_000_000, 'cond' => InventoryCondition::Good, 'loc' => 'Church compound', 'custodian' => true],
        ];

        $created = [];
        foreach ($items as $i) {
            $item = InventoryItem::query()->create([
                'tag' => $i['tag'],
                'name' => $i['name'],
                'inventory_category_id' => $categories->firstWhere('name', $i['cat'])?->id,
                'quantity' => $i['qty'],
                'serial_number' => $i['serial'] ?? null,
                'purchased_on' => now()->subMonths(random_int(3, 18))->toDateString(),
                'purchase_cost' => $i['cost'],
                'condition' => $i['cond'],
                'location' => $i['loc'],
                'custodian_id' => ($i['custodian'] ?? false) ? $members->random()?->id : null,
                'notes' => fake()->optional(0.3)->sentence(),
                'created_by' => $trustee?->id,
            ]);
            $created[] = $item;
        }

        // Maintenance log on the projector, linked to an expense
        $projector = collect($created)->firstWhere('tag', 'INV-0007');
        $general = Fund::query()->where('type', FundType::General)->first();
        $cat = ExpenseCategory::query()->firstWhere('name', 'Maintenance');

        $expense = Expense::query()->create([
            'expense_date' => now()->subDays(12)->toDateString(),
            'fund_id' => $general?->id,
            'expense_category_id' => $cat?->id,
            'supplier' => 'Projector Care Ltd',
            'description' => 'Projector lamp and lens repair',
            'amount' => 95_000,
            'created_by' => $trustee?->id,
        ]);
        app(ExpenseWorkflowService::class)->submit($expense->fresh());

        if ($projector) {
            InventoryMaintenanceLog::query()->create([
                'inventory_item_id' => $projector->id,
                'issue' => 'Lamp flickering and colour distortion',
                'reported_on' => now()->subDays(15)->toDateString(),
                'status' => MaintenanceStatus::Resolved,
                'cost' => 95_000,
                'expense_id' => $expense->id,
                'resolution_notes' => 'Replaced lamp and cleaned lens assembly.',
                'reported_by' => $trustee?->id,
            ]);
        }

        // Open maintenance issue on the sound mixer
        $mixer = collect($created)->firstWhere('tag', 'INV-0003');
        if ($mixer) {
            InventoryMaintenanceLog::query()->create([
                'inventory_item_id' => $mixer->id,
                'issue' => 'Channel 4 fader intermittent static',
                'reported_on' => now()->subDays(4)->toDateString(),
                'status' => MaintenanceStatus::Open,
                'reported_by' => $trustee?->id,
            ]);
        }

        // Last month stock-take
        $stocktake = InventoryStocktake::query()->create([
            'taken_on' => now()->subMonth()->startOfMonth()->addDays(6)->toDateString(),
            'notes' => 'Annual physical verification',
            'taken_by' => $trustee?->id,
        ]);

        foreach (array_slice($created, 0, 6) as $item) {
            $stocktake->lines()->create([
                'inventory_item_id' => $item->id,
                'result' => InventoryCondition::Good,
                'notes' => 'Verified in good condition',
            ]);
        }
        $stocktake->lines()->create([
            'inventory_item_id' => $created[6]->id,
            'result' => InventoryCondition::Missing,
            'notes' => 'Projector not found during count — under investigation',
        ]);
    }

    private function seedPeriods(): void
    {
        // Ensure the current and previous periods exist as open
        AccountingPeriod::query()->firstOrCreate(
            ['year' => now()->year, 'month' => now()->month],
            ['status' => AccountingPeriodStatus::Open],
        );
        AccountingPeriod::query()->firstOrCreate(
            ['year' => now()->subMonth()->year, 'month' => now()->subMonth()->month],
            ['status' => AccountingPeriodStatus::Open],
        );
    }

    private function guarded(callable $callback): void
    {
        try {
            $callback();
        } catch (ClosedPeriodException) {
            // Skip records dated inside a locked accounting period
        }
    }
}
