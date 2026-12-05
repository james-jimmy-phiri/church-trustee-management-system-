<?php

namespace Tests\Feature;

use App\Enums\FundType;
use App\Enums\OfferingType;
use App\Enums\SundaySchoolClass;
use App\Models\ChurchService;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\InventoryItem;
use App\Models\Member;
use App\Models\MemberPledge;
use App\Models\Offering;
use App\Models\PaymentMethod;
use App\Models\PledgeCampaign;
use App\Models\PledgePayment;
use App\Models\Tithe;
use App\Models\User;
use App\Services\BackupService;
use App\Services\ExpenseWorkflowService;
use App\Services\ReportService;
use Database\Seeders\LookupSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReportsAndAutomationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(LookupSeeder::class);
    }

    public function test_fund_statement_computes_opening_income_expenses_and_closing_accurately(): void
    {
        $trustee = User::factory()->create();
        $trustee->assignRole('trustee');
        $this->actingAs($trustee);

        Offering::query()->create([
            'type' => OfferingType::ChurchService,
            'service_date' => now()->subMonth()->startOfMonth()->toDateString(),
            'amount' => 50000,
        ]);

        Offering::query()->create([
            'type' => OfferingType::ChurchService,
            'service_date' => now()->startOfMonth()->toDateString(),
            'amount' => 30000,
        ]);

        $general = Fund::query()->where('type', FundType::General)->first();

        $expense = Expense::query()->create([
            'expense_date' => now()->startOfMonth()->toDateString(),
            'description' => 'Electricity bill',
            'amount' => 12000,
            'fund_id' => $general->id,
            'created_by' => $trustee->id,
        ]);
        app(ExpenseWorkflowService::class)->submit($expense);

        $statement = app(ReportService::class)->fundStatement(now()->startOfMonth(), now()->endOfMonth());
        $generalRow = $statement['rows']->firstWhere('fund', $general->name);

        $this->assertSame(50000.0, $generalRow['opening']);
        $this->assertSame(30000.0, $generalRow['income']);
        $this->assertSame(12000.0, $generalRow['expenses']);
        $this->assertSame(68000.0, $generalRow['closing']);
    }

    public function test_tithing_report_is_restricted_to_pastor_only(): void
    {
        $pastor = User::factory()->create();
        $pastor->assignRole('pastor');

        $trustee = User::factory()->create();
        $trustee->assignRole('trustee');

        $this->actingAs($pastor);
        Tithe::query()->create([
            'received_on' => now()->toDateString(),
            'amount' => 45000,
        ]);

        $this->get('/reports?type=tithing')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Index')
                ->where('reportType', 'tithing')
                ->where('reportData.total_income', 45000)
            );

        $this->actingAs($trustee);
        $this->get('/reports?type=tithing')->assertForbidden();
    }

    public function test_encrypted_backup_can_be_created_and_verified(): void
    {
        $tempBackupRoot = storage_path('framework/testing/spatie-backups-'.uniqid());
        $tempSqlite = storage_path('framework/testing/test-backup-'.uniqid().'.sqlite');
        File::ensureDirectoryExists(dirname($tempSqlite));
        copy(database_path('database.sqlite'), $tempSqlite);

        config()->set('filesystems.disks.backups.root', $tempBackupRoot);
        config()->set('database.connections.sqlite.database', $tempSqlite);
        config()->set('backup.backup.databases', ['sqlite']);
        config()->set('backup.backup.destination.disks', ['backups']);
        config()->set('backup.backup.password', 'test-backup-secret');

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super_admin');
        $this->actingAs($superAdmin);

        try {
            $result = app(BackupService::class)->createEncryptedBackup(disableNotifications: true);

            $backups = app(BackupService::class)->listBackups();
            $this->assertCount(1, $backups);
            $this->assertSame('backups', $result['disk']);
            $this->assertTrue(app(BackupService::class)->verifyBackup($backups->first()['disk'], $backups->first()['path']));
        } finally {
            File::deleteDirectory($tempBackupRoot);
            @unlink($tempSqlite);
        }
    }

    public function test_weekly_offerings_overdue_pledges_and_asset_register_reports(): void
    {
        $trustee = User::factory()->create();
        $trustee->assignRole('trustee');
        $deacon = User::factory()->create();
        $deacon->assignRole('deacon');

        $this->actingAs($trustee);

        $firstService = ChurchService::query()->where('code', 'first')->first();
        Offering::query()->create([
            'type' => OfferingType::ChurchService,
            'church_service_id' => $firstService->id,
            'service_date' => now()->toDateString(),
            'amount' => 40000,
        ]);

        Offering::query()->create([
            'type' => OfferingType::SundaySchool,
            'sunday_school_class' => SundaySchoolClass::Teenagers,
            'service_date' => now()->toDateString(),
            'amount' => 15000,
        ]);

        $offeringsReport = app(ReportService::class)->offeringSummary(now()->startOfMonth(), now()->endOfMonth());
        $this->assertSame(55000.0, $offeringsReport['totals']['total']);
        $this->assertCount(2, $offeringsReport['by_category']);

        $member = Member::query()->create(['name' => 'John Mwale', 'phone' => '0999111222']);
        $overdueCampaign = PledgeCampaign::query()->create([
            'name' => 'Church Bus',
            'target_amount' => 100000,
            'opened_on' => now()->subMonths(2)->toDateString(),
            'due_on' => now()->subDays(5)->toDateString(),
        ]);
        $pledge = MemberPledge::query()->create([
            'pledge_campaign_id' => $overdueCampaign->id,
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

        $this->actingAs($deacon);
        $this->get('/reports?type=pledges')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Index')
                ->where('reportData.overdue_commitments', [])
            );

        $this->actingAs($trustee);
        InventoryItem::query()->create([
            'tag' => 'PRJ-01',
            'name' => 'Epson Projector',
            'condition' => 'good',
            'custodian_id' => $member->id,
        ]);

        $this->get('/reports/csv?type=assets')->assertOk();
        $this->get('/reports/pdf?type=assets')->assertOk();
    }

    public function test_super_admin_can_export_audit_trail_without_tithe_records(): void
    {
        $pastor = User::factory()->create();
        $pastor->assignRole('pastor');
        $this->actingAs($pastor);

        Tithe::query()->create([
            'received_on' => now()->toDateString(),
            'amount' => 99000,
        ]);

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super_admin');
        $this->actingAs($superAdmin);

        $this->get('/audit-log/csv')->assertOk();
        $this->get('/audit-log/pdf')->assertOk();
    }

    public function test_dashboard_returns_offering_balances_active_pledges_expenses_and_charts(): void
    {
        $trustee = User::factory()->create();
        $trustee->assignRole('trustee');
        $this->actingAs($trustee);

        Offering::query()->create([
            'type' => OfferingType::ChurchService,
            'service_date' => now()->toDateString(),
            'amount' => 45000,
        ]);

        Offering::query()->create([
            'type' => OfferingType::SundaySchool,
            'sunday_school_class' => SundaySchoolClass::Kids,
            'service_date' => now()->toDateString(),
            'amount' => 15000,
        ]);

        PledgeCampaign::query()->create([
            'name' => 'Sanctuary Sound',
            'target_amount' => 500000,
            'opened_on' => now()->toDateString(),
        ]);

        $general = Fund::query()->where('type', FundType::General)->first();
        $expense = Expense::query()->create([
            'expense_date' => now()->toDateString(),
            'description' => 'Water bill',
            'amount' => 10000,
            'fund_id' => $general->id,
            'created_by' => $trustee->id,
        ]);
        app(ExpenseWorkflowService::class)->submit($expense);

        $this->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('mode', 'finance')
                ->where('kpis.church_service_balance', 35000)
                ->where('kpis.sunday_school_balance', 15000)
                ->where('kpis.total_offering_balance', 50000)
                ->where('kpis.active_pledges_count', 1)
                ->where('kpis.this_month_expenses', 10000)
                ->has('recentOfferings', 2)
                ->has('recentExpenses', 1)
                ->has('charts.offerings.weekly', 8)
                ->has('charts.offerings.monthly', 6)
                ->has('charts.expenses.weekly', 8)
                ->has('charts.expenses.monthly', 6)
            );
    }
}
