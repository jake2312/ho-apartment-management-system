<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            ['building' => 'A', 'floor' => '1', 'unit_number' => 'A-101', 'monthly_rent' => 12000, 'status' => 'vacant'],
            ['building' => 'A', 'floor' => '1', 'unit_number' => 'A-102', 'monthly_rent' => 11500, 'status' => 'vacant'],
            ['building' => 'A', 'floor' => '2', 'unit_number' => 'A-201', 'monthly_rent' => 13000, 'status' => 'vacant'],
            ['building' => 'B', 'floor' => '1', 'unit_number' => 'B-101', 'monthly_rent' => 9000, 'status' => 'vacant'],
            ['building' => 'B', 'floor' => '2', 'unit_number' => 'B-201', 'monthly_rent' => 9500, 'status' => 'vacant'],
            ['building' => 'C', 'floor' => '1', 'unit_number' => 'C-101', 'monthly_rent' => 8500, 'status' => 'vacant'],
        ];

        foreach ($units as $unit) {
            Unit::updateOrCreate(
                [
                    'building' => $unit['building'],
                    'unit_number' => $unit['unit_number'],
                ],
                $unit
            );
        }
    }
}
