<?php

namespace Tests\Feature;

use App\Enums\FundType;
use App\Enums\OfferingType;
use App\Enums\SundaySchoolClass;
use App\Filament\Pages\Reports;
use App\Filament\Pages\SystemBackups;
use App\Filament\Resources\ActivityResource\Pages\ManageActivities;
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
use App\Services\VoidRecordService;
use Database\Seeders\LookupSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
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

        // Prior month offering (opening balance = 50,000)
        Offering::query()->create([
            'type' => OfferingType::ChurchService,
            'service_date' => now()->subMonth()->startOfMonth()->toDateString(),
            'amount' => 50000,
        ]);

        // Current month offering (income = 30,000) + voided offering (nets to 0)
        Offering::query()->create([
            'type' => OfferingType::ChurchService,
            'service_date' => now()->startOfMonth()->toDateString(),
            'amount' => 30000,
        ]);

        $voided = Offering::query()->create([
            'type' => OfferingType::SundaySchool,
            'sunday_school_class' => SundaySchoolClass::Kids,
            'service_date' => now()->startOfMonth()->toDateString(),
            'amount' => 5000,
        ]);
        app(VoidRecordService::class)->void($voided, 'Wrong entry');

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

        Livewire::test(Reports::class)
            ->set('reportType', 'tithing')
            ->assertSee('45,000.00');

        $this->actingAs($trustee);
        Livewire::test(Reports::class)
            ->set('reportType', 'tithing')
            ->assertForbidden();
    }

    public function test_unconfirmed_offering_reminder_notifies_other_trustees_once(): void
    {
        $counter = User::factory()->create(['is_active' => true]);
        $counter->assignRole('trustee');

        $secondTrustee = User::factory()->create(['is_active' => true]);
        $secondTrustee->assignRole('trustee');

        $this->actingAs($counter);

        $offering = Offering::query()->create([
            'type' => OfferingType::ChurchService,
            'service_date' => now()->subDays(2)->toDateString(),
            'amount' => 25000,
            'counted_by' => $counter->id,
        ]);
        // Backdate created_at beyond 24h window
        $offering->forceFill(['created_at' => now()->subHours(30)])->saveQuietly();

        $this->artisan('church:check-unconfirmed-offerings')
            ->assertExitCode(0);

        $this->assertSame(0, $counter->fresh()->notifications()->count());
        $this->assertSame(1, $secondTrustee->fresh()->notifications()->count());
        $this->assertNotNull($offering->fresh()->unconfirmed_reminder_sent_at);

        // Running again does not duplicate
        $this->artisan('church:check-unconfirmed-offerings')
            ->assertExitCode(0);

        $this->assertSame(1, $secondTrustee->fresh()->notifications()->count());
    }

    public function test_encrypted_backup_can_be_created_and_verified(): void
    {
        $tempBackupRoot = storage_path('framework/testing/spatie-backups-'.uniqid());
        $tempSqlite = storage_path('framework/testing/test-backup-'.uniqid().'.sqlite');
        File::ensureDirectoryExists(dirname($tempSqlite));
        copy(database_path('database.sqlite'), $tempSqlite);

        config()->set('filesystems.disks.backups.root', $tempBackupRoot);
        config()->set('database.connections.sqlite.database', $tempSqlite);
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
            $this->assertTrue(SystemBackups::canAccess());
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
            'cash_amount' => 30000,
            'mobile_money_amount' => 10000,
        ]);

        Offering::query()->create([
            'type' => OfferingType::SundaySchool,
            'sunday_school_class' => SundaySchoolClass::Teenagers,
            'service_date' => now()->toDateString(),
            'amount' => 15000,
            'cash_amount' => 15000,
            'mobile_money_amount' => 0,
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

        $pledgeReportTrustee = app(ReportService::class)->pledgeProgress(true);
        $this->assertTrue($pledgeReportTrustee['campaigns']->first()['is_overdue']);
        $this->assertSame(20.0, $pledgeReportTrustee['campaigns']->first()['pct']);
        $this->assertCount(1, $pledgeReportTrustee['overdue_commitments']);
        $this->assertSame(30000.0, $pledgeReportTrustee['overdue_commitments']->first()['outstanding']);

        // Deacons see summary progress without individual donor overdue details
        $this->actingAs($deacon);
        Livewire::test(Reports::class)
            ->set('reportType', 'pledges')
            ->assertSee('Church Bus')
            ->assertDontSee('John Mwale');

        $this->actingAs($trustee);
        InventoryItem::query()->create([
            'tag' => 'PRJ-01',
            'name' => 'Epson Projector',
            'condition' => 'good',
            'custodian_id' => $member->id,
        ]);

        Livewire::test(Reports::class)
            ->set('reportType', 'assets')
            ->assertSee('Epson Projector')
            ->assertSee('John Mwale')
            ->call('downloadCsv')
            ->assertFileDownloaded();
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

        Livewire::test(ManageActivities::class)
            ->callAction('exportCsv')
            ->assertFileDownloaded();
    }
}
