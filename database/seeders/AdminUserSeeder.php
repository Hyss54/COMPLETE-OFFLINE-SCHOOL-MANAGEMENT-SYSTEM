<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $superAdminRole = Role::where('slug', 'super_admin')->firstOrFail();
        $adminDept = Department::where('code', 'ADMIN')->first();

        $admin = User::firstOrCreate(
            ['username' => 'superadmin'],
            [
                'full_name' => 'System Super Administrator',
                'email' => 'admin@educore.local',
                'phone' => '+233 30 000 0000',
                'password' => 'Admin@2026!',
                'is_active' => true,
                'must_change_password' => false,
            ]
        );

        $admin->roles()->syncWithoutDetaching([
            $superAdminRole->id => ['is_primary' => true],
        ]);

        if ($adminDept) {
            $admin->departments()->syncWithoutDetaching([
                $adminDept->id => ['is_head' => true],
            ]);
        }
    }
}
