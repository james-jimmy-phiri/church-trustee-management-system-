<?php

namespace Tests\Feature;

use App\Enums\FundType;
use App\Enums\OfferingType;
use App\Models\Fund;
use App\Models\Offering;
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
            'cash_amount' => 10000,
            'mobile_money_amount' => 5000,
        ]);

        $fund = Fund::query()->where('type', FundType::General)->first();

        $this->assertSame('15000.00', $fund->balance());
        $this->assertSame(1, $offering->ledgerEntries()->count());
    }

    public function test_voiding_an_offering_reverses_the_ledger(): void
    {
        $trustee = User::factory()->create();
        $trustee->assignRole('trustee');
        $this->actingAs($trustee);

        $offering = Offering::query()->create([
            'type' => OfferingType::ChurchService,
            'service_date' => now()->toDateString(),
            'amount' => 8000,
        ]);

        app(VoidRecordService::class)->void($offering, 'Typed the wrong total');

        $fund = Fund::query()->where('type', FundType::General)->first();

        $this->assertSame('0.00', $fund->balance());
        $this->assertTrue($offering->fresh()->isVoided());
    }
}
