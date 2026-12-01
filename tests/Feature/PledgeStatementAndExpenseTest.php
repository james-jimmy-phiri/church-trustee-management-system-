<?php

namespace Tests\Feature;

use App\Enums\FundType;
use App\Enums\MaintenanceStatus;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\InventoryItem;
use App\Models\InventoryMaintenanceLog;
use App\Models\Member;
use App\Models\MemberPledge;
use App\Models\PaymentMethod;
use App\Models\PledgeCampaign;
use App\Models\PledgePayment;
use App\Models\User;
use Database\Seeders\LookupSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PledgeStatementAndExpenseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(LookupSeeder::class);
    }

    public function test_member_pledge_statement_pdf_can_be_downloaded(): void
    {
        $trustee = User::factory()->create();
        $trustee->assignRole('trustee');
        $this->actingAs($trustee);

        $member = Member::query()->create([
            'name' => 'Chifundo Banda',
            'phone' => '0991234567',
            'email' => 'chifundo@example.test',
        ]);

        $campaign = PledgeCampaign::query()->create([
            'name' => 'Roof Repair',
            'target_amount' => 1000000,
            'opened_on' => now()->toDateString(),
        ]);

        $pledge = MemberPledge::query()->create([
            'pledge_campaign_id' => $campaign->id,
            'member_id' => $member->id,
            'pledged_amount' => 50000,
        ]);

        $method = PaymentMethod::query()->first();

        PledgePayment::query()->create([
            'member_pledge_id' => $pledge->id,
            'paid_on' => now()->toDateString(),
            'amount' => 20000,
            'payment_method_id' => $method->id,
        ]);

        $response = $this->get(route('members.pledge-statement', $member));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_super_admin_cannot_download_member_pledge_statement(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super_admin');
        $this->actingAs($superAdmin);

        $member = Member::query()->create([
            'name' => 'Grace Phiri',
        ]);

        $this->get(route('members.pledge-statement', $member))->assertForbidden();
    }

    public function test_maintenance_log_can_link_to_an_expense(): void
    {
        $trustee = User::factory()->create();
        $trustee->assignRole('trustee');
        $this->actingAs($trustee);

        $fund = Fund::query()->where('type', FundType::General)->first();

        $expense = Expense::query()->create([
            'expense_date' => now()->toDateString(),
            'description' => 'PA System Cable Replacement',
            'amount' => 35000,
            'fund_id' => $fund->id,
            'status' => 'approved',
        ]);

        $item = InventoryItem::query()->create([
            'tag' => 'AST-001',
            'name' => 'PA Amplifier',
            'condition' => 'good',
        ]);

        $log = InventoryMaintenanceLog::query()->create([
            'inventory_item_id' => $item->id,
            'issue' => 'Blown audio cable connector',
            'reported_on' => now()->toDateString(),
            'status' => MaintenanceStatus::Resolved,
            'cost' => 35000,
            'expense_id' => $expense->id,
            'reported_by' => $trustee->id,
        ]);

        $this->assertSame($expense->id, $log->fresh()->expense->id);
    }
}
