<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class TenantSeeder extends Seeder
{
    public function run(): void
    {
        $juanUser = User::query()->where('email', 'tenant.juan@hoapartment.test')->first();

        Tenant::updateOrCreate(
            ['email' => 'juan.tenant@example.com'],
            [
                'user_id' => $juanUser?->id,
                'name' => 'Juan Dela Cruz',
                'phone' => '09170001111',
                'address' => '123 Rizal St, Ho City',
                'emergency_contact' => 'Maria Dela Cruz - 09170002222',
                'status' => 'active',
                'notes' => 'Prefers GCash payments.',
            ]
        );

        Tenant::updateOrCreate(
            ['email' => 'maria.santos@example.com'],
            [
                'name' => 'Maria Santos',
                'phone' => '09171112222',
                'address' => '45 Mabini Ave, Ho City',
                'emergency_contact' => 'Jose Santos - 09172223333',
                'status' => 'active',
                'notes' => 'Works night shift; prefer daytime visits only.',
            ]
        );

        Tenant::updateOrCreate(
            ['email' => 'pedro.reyes@example.com'],
            [
                'name' => 'Pedro Reyes',
                'phone' => '09173334444',
                'address' => '22 Bonifacio Road, Ho City',
                'emergency_contact' => 'Ana Reyes - 09174445555',
                'status' => 'moved_out',
                'notes' => 'Former tenant with complete settlement.',
            ]
        );
    }
}
