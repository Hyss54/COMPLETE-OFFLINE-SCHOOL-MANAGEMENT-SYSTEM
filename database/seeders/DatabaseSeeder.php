<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RbacSeeder::class,
            SchoolStructureSeeder::class,
            AcademicAssessmentSeeder::class,
            FinanceSeeder::class,
            OperationsSeeder::class,
            AdminUserSeeder::class,
        ]);
    }
}
