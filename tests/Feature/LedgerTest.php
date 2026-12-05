<?php

namespace Tests\Feature;

use App\Enums\FundType;
use App\Enums\OfferingType;
use App\Models\Fund;
use App\Models\Offering;
use App\Models\Tithe;
use App\Models\User;
use App\Services\VoidRecordService;
use Database\Seeders\LookupSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LedgerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(LookupSeeder::class);
    }

    public function test_recording_an_offering_credits_the_general_fund(): void
    {
        $trustee = User::factory()->create();
        $trustee->assignRole('trustee');
        $this->actingAs($trustee);

        $offering = Offering::query()->create([
            'type' => OfferingType::ChurchService,
            'service_date' => now()->toDateString(),
            'amount' => 15000,
        ]);

        $fund = Fund::query()->where('type', FundType::General)->first();

        $this->assertSame('15000.00', $fund->balance());
        $this->assertSame(1, $offering->ledgerEntries()->count());
    }

    public function test_voiding_a_tithe_reverses_the_ledger(): void
    {
        $pastor = User::factory()->create();
        $pastor->assignRole('pastor');
        $this->actingAs($pastor);

        $tithe = Tithe::query()->create([
            'received_on' => now()->toDateString(),
            'amount' => 8000,
        ]);

        app(VoidRecordService::class)->void($tithe, 'Duplicate entry');

        $fund = Fund::withoutGlobalScopes()->where('type', FundType::Tithe)->first();

        $this->assertSame('0.00', $fund->balance());
        $this->assertTrue($tithe->fresh()->isVoided());
    }
}
