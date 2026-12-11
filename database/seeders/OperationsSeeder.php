<?php

namespace Database\Seeders;

use App\Models\InventoryCategory;
use App\Models\LeaveType;
use App\Models\LibraryCategory;
use Illuminate\Database\Seeder;

class OperationsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Annual Leave', 'max_days_per_year' => 21, 'is_paid' => true],
            ['name' => 'Sick Leave', 'max_days_per_year' => 14, 'is_paid' => true],
            ['name' => 'Maternity / Paternity Leave', 'max_days_per_year' => 84, 'is_paid' => true],
            ['name' => 'Study / Exam Leave', 'max_days_per_year' => 10, 'is_paid' => true],
            ['name' => 'Unpaid Personal Leave', 'max_days_per_year' => 30, 'is_paid' => false],
        ] as $lt) {
            LeaveType::firstOrCreate(['name' => $lt['name']], $lt);
        }

        foreach ([
            ['code' => 'TEXT', 'name' => 'Core Textbooks (NaCCA / WASSCE)'],
            ['code' => 'SCI', 'name' => 'Science & Mathematics'],
            ['code' => 'LIT', 'name' => 'Literature & Fiction'],
            ['code' => 'REF', 'name' => 'Reference & Encyclopedias'],
            ['code' => 'ICT', 'name' => 'Computing & Technology'],
            ['code' => 'KID', 'name' => 'Early Readers (KG / Primary)'],
        ] as $lc) {
            LibraryCategory::firstOrCreate(['code' => $lc['code']], $lc);
        }

        foreach ([
            ['code' => 'STAT', 'name' => 'Stationery & Office Supplies', 'item_type' => 'consumable'],
            ['code' => 'LAB_CON', 'name' => 'Science Lab Consumables', 'item_type' => 'consumable'],
            ['code' => 'CLEAN', 'name' => 'Cleaning & Sanitation Supplies', 'item_type' => 'consumable'],
            ['code' => 'FURN', 'name' => 'Classroom & Office Furniture', 'item_type' => 'fixed_asset'],
            ['code' => 'IT_EQ', 'name' => 'Computers, Projectors & Printers', 'item_type' => 'fixed_asset'],
            ['code' => 'LAB_EQ', 'name' => 'Laboratory Equipment', 'item_type' => 'fixed_asset'],
        ] as $ic) {
            InventoryCategory::firstOrCreate(['code' => $ic['code']], $ic);
        }
    }
}
