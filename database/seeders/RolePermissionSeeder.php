<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'users.view', 'users.manage',
            'members.view', 'members.manage', 'members.create',
            'offerings.view', 'offerings.create', 'offerings.void',
            'pledges.view', 'pledges.create', 'pledges.void',
            'donations.view', 'donations.create', 'donations.void',
            'expenses.view', 'expenses.create', 'expenses.void', 'expenses.approve',
            'funds.view', 'funds.manage',
            'reports.view', 'reports.export', 'reports.tithing',
            'tithes.view', 'tithes.manage',
            'inventory.view', 'inventory.manage', 'inventory.create',
            'periods.close', 'periods.unlock',
            'system.config', 'system.logs', 'system.jobs',
            'audit.view',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $map = [
            'super_admin' => [
                'users.view', 'system.config', 'system.logs', 'system.jobs', 'audit.view',
            ],
            'system_admin' => [
                'users.view', 'users.manage',
            ],
            'pastor' => [
                'users.view', 'users.manage',
                'members.view',
                'offerings.view', 'pledges.view', 'donations.view',
                'expenses.view', 'expenses.approve',
                'funds.view',
                'reports.view', 'reports.export', 'reports.tithing',
                'tithes.view', 'tithes.manage',
                'inventory.view',
                'periods.unlock',
            ],
            'trustee' => [
                'users.view', 'users.manage',
                'members.view', 'members.manage', 'members.create',
                'offerings.view', 'offerings.create', 'offerings.void',
                'pledges.view', 'pledges.create', 'pledges.void',
                'donations.view', 'donations.create', 'donations.void',
                'expenses.view', 'expenses.create', 'expenses.void',
                'funds.view', 'funds.manage',
                'reports.view', 'reports.export',
                'inventory.view', 'inventory.manage', 'inventory.create',
                'periods.close',
            ],
            'deacon' => [
                'members.view',
                'offerings.view', 'pledges.view', 'donations.view',
                'expenses.view', 'funds.view',
                'reports.view',
                'inventory.view',
            ],
        ];

        foreach ($map as $role => $perms) {
            $roleModel = Role::findOrCreate($role, 'web');
            $roleModel->syncPermissions($perms);
        }
    }
}
