<?php

namespace Database\Seeders;

use App\Enums\FundType;
use App\Models\ChurchService;
use App\Models\ExpenseCategory;
use App\Models\Fund;
use App\Models\InventoryCategory;
use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class LookupSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['name' => 'First service', 'code' => 'first', 'sort_order' => 1],
            ['name' => 'Second service', 'code' => 'second', 'sort_order' => 2],
            ['name' => 'Midweek', 'code' => 'midweek', 'sort_order' => 3],
            ['name' => 'Special', 'code' => 'special', 'sort_order' => 4],
        ];

        foreach ($services as $service) {
            ChurchService::query()->updateOrCreate(['code' => $service['code']], $service + ['is_active' => true]);
        }

        $methods = [
            ['name' => 'Cash', 'code' => 'cash', 'requires_reference' => false, 'sort_order' => 1],
            ['name' => 'Airtel Money', 'code' => 'airtel_money', 'requires_reference' => true, 'sort_order' => 2],
            ['name' => 'TNM Mpamba', 'code' => 'tnm_mpamba', 'requires_reference' => true, 'sort_order' => 3],
            ['name' => 'Bank deposit', 'code' => 'bank', 'requires_reference' => true, 'sort_order' => 4],
            ['name' => 'Other', 'code' => 'other', 'requires_reference' => true, 'sort_order' => 5],
        ];

        foreach ($methods as $method) {
            PaymentMethod::query()->updateOrCreate(['code' => $method['code']], $method + ['is_active' => true]);
        }

        foreach (['Utilities', 'Maintenance', 'Ministry', 'Transport', 'Welfare', 'Supplies', 'Other'] as $name) {
            ExpenseCategory::query()->updateOrCreate(['name' => $name], ['is_active' => true]);
        }

        foreach (['Furniture', 'Music instruments', 'Electronics', 'Kitchen', 'Vehicles', 'Other'] as $name) {
            InventoryCategory::query()->updateOrCreate(['name' => $name], ['is_active' => true]);
        }

        $funds = [
            ['name' => 'General (Church offerings)', 'type' => FundType::General, 'is_restricted' => false],
            ['name' => 'Sunday school', 'type' => FundType::SundaySchool, 'is_restricted' => true],
            ['name' => 'Well-wisher gifts', 'type' => FundType::Donation, 'is_restricted' => true],
            ['name' => 'Other / restricted', 'type' => FundType::Other, 'is_restricted' => true],
            ['name' => 'Tithing', 'type' => FundType::Tithe, 'is_restricted' => true],
        ];

        foreach ($funds as $fund) {
            Fund::withoutGlobalScopes()->updateOrCreate(
                ['type' => $fund['type']],
                $fund + ['is_active' => true],
            );
        }
    }
}
