<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Super Admin',
                'email' => 'super@eaglesnest.test',
                'roles' => ['super_admin'],
            ],
            [
                'name' => 'System Admin',
                'email' => 'admin@eaglesnest.test',
                'roles' => ['system_admin'],
            ],
            [
                'name' => 'Pastor',
                'email' => 'pastor@eaglesnest.test',
                'roles' => ['pastor', 'system_admin'],
            ],
            [
                'name' => 'Trustee',
                'email' => 'trustee@eaglesnest.test',
                'roles' => ['trustee', 'system_admin'],
            ],
            [
                'name' => 'Deacon',
                'email' => 'deacon@eaglesnest.test',
                'roles' => ['deacon'],
            ],
        ];

        foreach ($users as $data) {
            $user = User::query()->updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );
            $user->syncRoles($data['roles']);
        }
    }
}
