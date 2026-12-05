<?php

namespace Tests\Feature;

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

        $this->get('/tithes')->assertForbidden();
        $this->get('/offerings')->assertOk();
    }

    public function test_pastor_can_manage_tithes_and_view_offerings(): void
    {
        $pastor = User::factory()->create();
        $pastor->assignRole('pastor');
        $this->actingAs($pastor);

        $this->get('/tithes')->assertOk();
        $this->get('/offerings')->assertOk();
        $this->post('/offerings', [])->assertForbidden();
    }

    public function test_deacon_is_read_only_on_offerings(): void
    {
        $deacon = User::factory()->create();
        $deacon->assignRole('deacon');
        $this->actingAs($deacon);

        $this->get('/offerings')->assertOk();
        $this->post('/offerings', [])->assertForbidden();
        $this->get('/tithes')->assertForbidden();
    }

    public function test_super_admin_cannot_see_financial_modules(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);

        $this->get('/offerings')->assertForbidden();
        $this->get('/tithes')->assertForbidden();
        $this->get('/audit-log')->assertOk();
        $this->get('/backups')->assertOk();
    }
}
