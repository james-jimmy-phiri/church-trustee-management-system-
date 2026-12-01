<?php

namespace Tests\Feature;

use App\Filament\Resources\OfferingResource;
use App\Filament\Resources\TitheResource;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_trustee_cannot_open_tithing(): void
    {
        $trustee = User::factory()->create();
        $trustee->assignRole('trustee');
        $this->actingAs($trustee);

        $this->assertFalse(TitheResource::canViewAny());
        $this->assertTrue(OfferingResource::canViewAny());
        $this->assertTrue(OfferingResource::canCreate());
    }

    public function test_pastor_can_manage_tithes_and_view_offerings(): void
    {
        $pastor = User::factory()->create();
        $pastor->assignRole('pastor');
        $this->actingAs($pastor);

        $this->assertTrue(TitheResource::canViewAny());
        $this->assertTrue(TitheResource::canCreate());
        $this->assertTrue(OfferingResource::canViewAny());
        $this->assertFalse(OfferingResource::canCreate());
    }

    public function test_deacon_is_read_only_on_offerings(): void
    {
        $deacon = User::factory()->create();
        $deacon->assignRole('deacon');
        $this->actingAs($deacon);

        $this->assertTrue(OfferingResource::canViewAny());
        $this->assertFalse(OfferingResource::canCreate());
        $this->assertFalse(TitheResource::canViewAny());
    }

    public function test_super_admin_cannot_see_financial_modules(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);

        $this->assertFalse(OfferingResource::canViewAny());
        $this->assertFalse(TitheResource::canViewAny());
    }
}
