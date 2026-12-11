<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use App\Models\FeeCategory;
use App\Models\PaymentMethod;
use App\Models\Scholarship;
use Illuminate\Database\Seeder;

class FinanceSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['code' => 'TUIT', 'name' => 'Tuition Fee', 'is_mandatory' => true],
            ['code' => 'ADM', 'name' => 'Admission & Registration Fee', 'is_mandatory' => false],
            ['code' => 'EXAM', 'name' => 'Examination & Assessment Fee', 'is_mandatory' => true],
            ['code' => 'ICT', 'name' => 'ICT & Computer Lab Fee', 'is_mandatory' => true],
            ['code' => 'LIB', 'name' => 'Library Fee', 'is_mandatory' => true],
            ['code' => 'BOARD', 'name' => 'Boarding & Accommodation Fee', 'is_mandatory' => false],
            ['code' => 'FEED', 'name' => 'Feeding / Canteen Fee', 'is_mandatory' => false],
            ['code' => 'TRANS', 'name' => 'School Bus Transportation Fee', 'is_mandatory' => false],
        ] as $fc) {
            FeeCategory::firstOrCreate(['code' => $fc['code']], $fc);
        }

        foreach ([
            ['code' => 'CASH', 'name' => 'Cash (Accounts Office)', 'requires_reference' => false],
            ['code' => 'BANK', 'name' => 'Bank Transfer / Deposit', 'requires_reference' => true],
            ['code' => 'MOMO', 'name' => 'Mobile Money (MTN/Telecel/AT)', 'requires_reference' => true],
            ['code' => 'CHQ', 'name' => 'Bank Cheque', 'requires_reference' => true],
        ] as $pm) {
            PaymentMethod::firstOrCreate(['code' => $pm['code']], $pm);
        }

        foreach ([
            ['code' => 'UTIL', 'name' => 'Utilities (Electricity, Water, Telecom)'],
            ['code' => 'TEACH', 'name' => 'Teaching & Learning Materials'],
            ['code' => 'MAINT', 'name' => 'Repairs & Facility Maintenance'],
            ['code' => 'FEED_SUP', 'name' => 'Kitchen & Feeding Supplies'],
            ['code' => 'FUEL', 'name' => 'Transport & Generator Fuel'],
            ['code' => 'SAL', 'name' => 'Staff Salaries & Allowances'],
            ['code' => 'ADMIN', 'name' => 'Office & Administrative Expenses'],
        ] as $ec) {
            ExpenseCategory::firstOrCreate(['code' => $ec['code']], $ec);
        }

        Scholarship::firstOrCreate(
            ['code' => 'MERIT-50'],
            ['name' => 'Academic Merit Scholarship (50%)', 'coverage_type' => 'percentage', 'coverage_value' => 50.00, 'sponsor_name' => 'School Endowment Fund']
        );
        Scholarship::firstOrCreate(
            ['code' => 'STAFF-CH'],
            ['name' => 'Staff Child Tuition Waiver (100%)', 'coverage_type' => 'percentage', 'coverage_value' => 100.00, 'sponsor_name' => 'Board Policy']
        );
    }
}
