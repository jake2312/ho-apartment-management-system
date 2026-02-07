<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RoleAndUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@hoapartment.test'],
            [
                'name' => 'Ho Admin',
                'role' => User::ROLE_ADMIN,
                'phone' => '09171234567',
                'password' => Hash::make('password123'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff@hoapartment.test'],
            [
                'name' => 'Maintenance Staff',
                'role' => User::ROLE_STAFF,
                'phone' => '09179876543',
                'password' => Hash::make('password123'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'tenant.juan@hoapartment.test'],
            [
                'name' => 'Juan Dela Cruz',
                'role' => User::ROLE_TENANT,
                'phone' => '09170001111',
                'password' => Hash::make('password123'),
            ]
        );
    }
}
