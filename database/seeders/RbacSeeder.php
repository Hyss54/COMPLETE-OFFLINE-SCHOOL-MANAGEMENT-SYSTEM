<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Support\Permissions;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $permissionModels = [];
        foreach (Permissions::all() as $item) {
            $permissionModels[$item['slug']] = Permission::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'module' => $item['module'],
                    'name' => $item['name'],
                    'description' => $item['description'],
                ]
            );
        }

        $roles = [
            [
                'slug' => 'super_admin',
                'name' => 'Super Administrator',
                'description' => 'Complete system access, user/RBAC management, settings, backups, and audit logs.',
                'is_system' => true,
                'permissions' => array_keys($permissionModels),
            ],
            [
                'slug' => 'headmaster',
                'name' => 'Headmaster / Headmistress',
                'description' => 'Institutional overview, executive analytics, approvals, finance & academic oversight.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'dashboard.executive', 'users.view', 'academic_structure.view',
                    'admissions.view', 'admissions.approve', 'students.view', 'academics.view',
                    'attendance.view', 'exams.view', 'exams.approve', 'finance.view',
                    'finance.approve_adjustments', 'hr.view', 'library.view', 'inventory.view',
                    'transport.view', 'boarding.view', 'discipline.view', 'discipline.manage',
                    'communications.view', 'communications.manage', 'reports.view', 'audit.view',
                ],
            ],
            [
                'slug' => 'asst_head_academic',
                'name' => 'Assistant Headmaster (Academics)',
                'description' => 'Manage academic operations, monitor teachers, review lesson plans & results.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'academic_structure.view', 'academic_structure.manage',
                    'students.view', 'academics.view', 'academics.manage', 'attendance.view',
                    'attendance.correct', 'exams.view', 'exams.manage', 'exams.approve',
                    'communications.view', 'communications.manage', 'reports.view',
                ],
            ],
            [
                'slug' => 'asst_head_admin',
                'name' => 'Assistant Headmaster (Administration)',
                'description' => 'Monitor administrative activities, staff records, conduct, discipline & facilities.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'academic_structure.view', 'students.view', 'hr.view', 'hr.manage',
                    'attendance.view', 'discipline.view', 'discipline.manage', 'inventory.view',
                    'transport.view', 'boarding.view', 'communications.view', 'communications.manage', 'reports.view',
                ],
            ],
            [
                'slug' => 'accountant',
                'name' => 'Accountant / Account Office',
                'description' => 'Student billing, fee collection, receipts, scholarships, expenses & cashbook.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'students.view', 'finance.view', 'finance.collect',
                    'finance.expenses', 'communications.view', 'reports.view',
                ],
            ],
            [
                'slug' => 'admissions_officer',
                'name' => 'Admissions Officer',
                'description' => 'Student applications, entrance assessments, admissions approval & placement.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'academic_structure.view', 'admissions.view', 'admissions.create',
                    'admissions.approve', 'students.view', 'communications.view', 'reports.view',
                ],
            ],
            [
                'slug' => 'registrar',
                'name' => 'Registrar',
                'description' => 'Student biodata, transfers, class placement, promotions, withdrawals & graduation.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'academic_structure.view', 'admissions.view', 'students.view',
                    'students.manage', 'attendance.view', 'exams.view', 'communications.view', 'reports.view',
                ],
            ],
            [
                'slug' => 'class_teacher',
                'name' => 'Class Teacher',
                'description' => 'Assigned class dashboard, daily attendance, behaviour, SBA & class reports.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'academic_structure.view', 'students.view', 'academics.view',
                    'academics.teach', 'attendance.view', 'attendance.mark', 'exams.view',
                    'exams.enter_marks', 'discipline.view', 'discipline.manage', 'communications.view', 'reports.view',
                ],
            ],
            [
                'slug' => 'subject_teacher',
                'name' => 'Subject Teacher',
                'description' => 'Assigned subjects and classes, lesson plans, assignments & marks entry.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'academic_structure.view', 'students.view', 'academics.view',
                    'academics.teach', 'attendance.view', 'exams.view', 'exams.enter_marks', 'communications.view',
                ],
            ],
            [
                'slug' => 'exam_officer',
                'name' => 'Examination Officer',
                'description' => 'Exam schedules, assessment schemes, grading, broadsheets, report cards & BECE/WASSCE.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'academic_structure.view', 'students.view', 'academics.view',
                    'exams.view', 'exams.manage', 'exams.approve', 'communications.view', 'reports.view',
                ],
            ],
            [
                'slug' => 'librarian',
                'name' => 'Librarian',
                'description' => 'Book registration, categorization, borrowing, returns, overdue & fines.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'students.view', 'library.view', 'library.manage',
                    'communications.view', 'reports.view',
                ],
            ],
            [
                'slug' => 'school_nurse',
                'name' => 'School Nurse',
                'description' => 'Restricted student medical records, clinic visits, incidents & medications.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'students.view', 'medical.view', 'medical.manage',
                    'communications.view', 'reports.view',
                ],
            ],
            [
                'slug' => 'storekeeper',
                'name' => 'Storekeeper',
                'description' => 'Inventory assets, stock receipts, stock issues, suppliers & reorder alerts.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'inventory.view', 'inventory.manage', 'communications.view', 'reports.view',
                ],
            ],
            [
                'slug' => 'hr_officer',
                'name' => 'Human Resource Officer',
                'description' => 'Staff registration, qualifications, attendance, leave applications & appraisals.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'academic_structure.view', 'hr.view', 'hr.manage', 'hr.payroll',
                    'attendance.view', 'communications.view', 'reports.view',
                ],
            ],
            [
                'slug' => 'parent',
                'name' => 'Parent / Guardian',
                'description' => 'View linked children attendance, results, fee balances, payments & notices.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'students.view_own_children', 'communications.view',
                ],
            ],
            [
                'slug' => 'student',
                'name' => 'Student',
                'description' => 'Personal profile, timetable, attendance, published results, assignments & library.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'students.view_self', 'communications.view',
                ],
            ],
            [
                'slug' => 'bursar',
                'name' => 'Bursar / Finance Supervisor',
                'description' => 'Verify transactions, monitor daily collections & approve financial adjustments.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'students.view', 'finance.view', 'finance.approve_adjustments',
                    'hr.payroll', 'communications.view', 'reports.view', 'audit.view',
                ],
            ],
        ];

        foreach ($roles as $roleData) {
            $role = Role::updateOrCreate(
                ['slug' => $roleData['slug']],
                [
                    'name' => $roleData['name'],
                    'description' => $roleData['description'],
                    'is_system' => $roleData['is_system'],
                    'dashboard_route' => 'dashboard',
                ]
            );

            $permIds = collect($roleData['permissions'])
                ->map(fn (string $slug) => $permissionModels[$slug]->id ?? null)
                ->filter()
                ->all();

            $role->permissions()->sync($permIds);
        }
    }
}
