<?php

namespace Database\Seeders;

use App\Models\Lease;
use App\Models\Tenant;
use App\Models\Unit;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class LeaseSeeder extends Seeder
{
    public function run(): void
    {
        $today = Carbon::today();

        $juan = Tenant::query()->where('email', 'juan.tenant@example.com')->firstOrFail();
        $maria = Tenant::query()->where('email', 'maria.santos@example.com')->firstOrFail();
        $pedro = Tenant::query()->where('email', 'pedro.reyes@example.com')->firstOrFail();

        $unitA101 = Unit::query()->where('unit_number', 'A-101')->firstOrFail();
        $unitB201 = Unit::query()->where('unit_number', 'B-201')->firstOrFail();
        $unitA102 = Unit::query()->where('unit_number', 'A-102')->firstOrFail();

        Lease::updateOrCreate(
            [
                'tenant_id' => $juan->id,
                'unit_id' => $unitA101->id,
                'start_date' => $today->copy()->subMonths(2)->startOfMonth()->toDateString(),
            ],
            [
                'rent_amount' => 12000,
                'due_day' => 5,
                'contract_months' => 12,
                'move_in_date' => $today->copy()->subMonths(2)->startOfMonth()->toDateString(),
                'end_date' => $today->copy()->subMonths(2)->startOfMonth()->addMonthsNoOverflow(12)->subDay()->toDateString(),
                'deposit' => 12000,
                'status' => 'active',
                'alert_days_before' => 3,
                'alert_on_due' => true,
                'alert_days_overdue' => 2,
            ]
        );

        Lease::updateOrCreate(
            [
                'tenant_id' => $maria->id,
                'unit_id' => $unitB201->id,
                'start_date' => $today->copy()->subMonths(1)->startOfMonth()->toDateString(),
            ],
            [
                'rent_amount' => 9500,
                'due_day' => 10,
                'contract_months' => 6,
                'move_in_date' => $today->copy()->subMonths(1)->startOfMonth()->toDateString(),
                'end_date' => $today->copy()->subMonths(1)->startOfMonth()->addMonthsNoOverflow(6)->subDay()->toDateString(),
                'deposit' => 9500,
                'status' => 'active',
                'alert_days_before' => 2,
                'alert_on_due' => true,
                'alert_days_overdue' => 3,
            ]
        );

        Lease::updateOrCreate(
            [
                'tenant_id' => $pedro->id,
                'unit_id' => $unitA102->id,
                'start_date' => $today->copy()->subMonths(10)->startOfMonth()->toDateString(),
            ],
            [
                'rent_amount' => 11500,
                'due_day' => 5,
                'contract_months' => 8,
                'move_in_date' => $today->copy()->subMonths(10)->startOfMonth()->toDateString(),
                'end_date' => $today->copy()->subMonths(2)->endOfMonth()->toDateString(),
                'deposit' => 11500,
                'status' => 'ended',
                'ended_at' => $today->copy()->subMonths(2)->endOfMonth()->toDateString(),
                'notes' => 'Moved out after contract completion.',
            ]
        );

        Unit::query()->update(['status' => 'vacant']);
        Unit::query()->whereIn('id', [$unitA101->id, $unitB201->id])->update(['status' => 'occupied']);

        Tenant::query()->where('id', $juan->id)->update(['status' => 'active']);
        Tenant::query()->where('id', $maria->id)->update(['status' => 'active']);
        Tenant::query()->where('id', $pedro->id)->update(['status' => 'moved_out']);
    }
}
