<?php

namespace App\Support;

final class Permissions
{
    /**
     * Canonical permission catalog grouped by module.
     *
     * @return array<string, list<array{slug: string, name: string, description: string}>>
     */
    public static function catalog(): array
    {
        return [
            'dashboard' => [
                ['slug' => 'dashboard.view', 'name' => 'View Role Dashboard', 'description' => 'Access assigned institutional dashboard'],
                ['slug' => 'dashboard.executive', 'name' => 'View Executive Analytics', 'description' => 'View school-wide population, finance, and exam KPIs'],
            ],
            'users' => [
                ['slug' => 'users.view', 'name' => 'View Users', 'description' => 'List and inspect user accounts'],
                ['slug' => 'users.create', 'name' => 'Create Users', 'description' => 'Create new user accounts and assign roles'],
                ['slug' => 'users.update', 'name' => 'Update Users', 'description' => 'Edit user accounts, status, and department assignments'],
                ['slug' => 'users.reset_password', 'name' => 'Admin Password Reset', 'description' => 'Reset user passwords and unlock locked accounts'],
                ['slug' => 'users.delete', 'name' => 'Archive Users', 'description' => 'Deactivate or archive user accounts'],
            ],
            'roles' => [
                ['slug' => 'roles.view', 'name' => 'View Roles & Permissions', 'description' => 'View role definitions and assigned permissions'],
                ['slug' => 'roles.manage', 'name' => 'Manage Role Permissions', 'description' => 'Create custom roles and modify role permission matrices'],
            ],
            'settings' => [
                ['slug' => 'settings.view', 'name' => 'View System Settings', 'description' => 'View institutional profile and offline system settings'],
                ['slug' => 'settings.update', 'name' => 'Update System Settings', 'description' => 'Modify school profile, branding, security, and module toggles'],
                ['slug' => 'audit.view', 'name' => 'View Audit & Login Logs', 'description' => 'Inspect immutable system audit trails and login activity'],
                ['slug' => 'backups.manage', 'name' => 'Manage Backups & Restore', 'description' => 'Run local backups, configure backup paths, and restore data'],
            ],
            'academic_structure' => [
                ['slug' => 'academic_structure.view', 'name' => 'View Academic Structure', 'description' => 'View years, terms, levels, classes, streams, subjects, calendars'],
                ['slug' => 'academic_structure.manage', 'name' => 'Manage Academic Structure', 'description' => 'Create and update years, terms, levels, classes, programmes, subjects, and rules'],
            ],
            'admissions' => [
                ['slug' => 'admissions.view', 'name' => 'View Admissions', 'description' => 'View student admission applications'],
                ['slug' => 'admissions.create', 'name' => 'Create Admissions', 'description' => 'Submit new admission applications'],
                ['slug' => 'admissions.approve', 'name' => 'Approve Admissions', 'description' => 'Approve or reject admission applications and enroll students'],
            ],
            'students' => [
                ['slug' => 'students.view', 'name' => 'View Student Records', 'description' => 'Search and view student profiles'],
                ['slug' => 'students.manage', 'name' => 'Manage Student Records', 'description' => 'Edit biodata, guardians, transfers, withdrawals, and ID cards'],
                ['slug' => 'students.view_own_children', 'name' => 'View Own Children', 'description' => 'Parent access to linked children profiles'],
                ['slug' => 'students.view_self', 'name' => 'View Own Student Profile', 'description' => 'Student access to personal academic profile'],
            ],
            'academics' => [
                ['slug' => 'academics.view', 'name' => 'View Academic Operations', 'description' => 'View timetables, lesson plans, assignments, and teaching allocations'],
                ['slug' => 'academics.manage', 'name' => 'Manage Academic Operations', 'description' => 'Manage allocations, timetables, and approve lesson plans'],
                ['slug' => 'academics.teach', 'name' => 'Teaching Operations', 'description' => 'Submit lesson plans, syllabus coverage, and assignments for assigned classes'],
            ],
            'attendance' => [
                ['slug' => 'attendance.view', 'name' => 'View Attendance', 'description' => 'View student and staff attendance reports'],
                ['slug' => 'attendance.mark', 'name' => 'Mark Attendance', 'description' => 'Mark daily attendance for assigned classes'],
                ['slug' => 'attendance.correct', 'name' => 'Correct Attendance', 'description' => 'Perform audited attendance corrections'],
            ],
            'examinations' => [
                ['slug' => 'exams.view', 'name' => 'View Examinations', 'description' => 'View exam schedules, broadsheets, and published results'],
                ['slug' => 'exams.enter_marks', 'name' => 'Enter Assessment Marks', 'description' => 'Enter CA and exam scores for assigned subjects'],
                ['slug' => 'exams.manage', 'name' => 'Manage Examinations', 'description' => 'Configure exams, grading scales, verify marks, generate report cards'],
                ['slug' => 'exams.approve', 'name' => 'Approve & Publish Results', 'description' => 'Approve marks and publish official results'],
            ],
            'finance' => [
                ['slug' => 'finance.view', 'name' => 'View Financial Records', 'description' => 'View fee structures, invoices, receipts, and financial summaries'],
                ['slug' => 'finance.collect', 'name' => 'Collect Fees & Issue Receipts', 'description' => 'Create invoices, record payments, and print receipts'],
                ['slug' => 'finance.expenses', 'name' => 'Manage Expenses', 'description' => 'Record expense vouchers and supplier payments'],
                ['slug' => 'finance.approve_adjustments', 'name' => 'Verify & Approve Adjustments', 'description' => 'Verify daily collections and approve reversals/adjustments'],
            ],
            'hr' => [
                ['slug' => 'hr.view', 'name' => 'View Staff Records', 'description' => 'View staff directory and attendance'],
                ['slug' => 'hr.manage', 'name' => 'Manage Staff & HR', 'description' => 'Register staff, manage leave, appraisals, and documents'],
                ['slug' => 'hr.payroll', 'name' => 'Access Restricted Payroll', 'description' => 'View and manage confidential staff salary records'],
            ],
            'library' => [
                ['slug' => 'library.view', 'name' => 'View Library Catalog', 'description' => 'Search books and view borrowing history'],
                ['slug' => 'library.manage', 'name' => 'Manage Library Circulation', 'description' => 'Register books, issue/return copies, and manage fines'],
            ],
            'inventory' => [
                ['slug' => 'inventory.view', 'name' => 'View Inventory & Assets', 'description' => 'View stock balances and fixed asset register'],
                ['slug' => 'inventory.manage', 'name' => 'Manage Inventory & Procurement', 'description' => 'Record stock receipts, issues, POs, and assets'],
            ],
            'transport' => [
                ['slug' => 'transport.view', 'name' => 'View Transport', 'description' => 'View routes, buses, and allocations'],
                ['slug' => 'transport.manage', 'name' => 'Manage Transport', 'description' => 'Manage vehicles, drivers, routes, maintenance, and fuel'],
            ],
            'boarding' => [
                ['slug' => 'boarding.view', 'name' => 'View Boarding', 'description' => 'View dormitories, beds, and roll calls'],
                ['slug' => 'boarding.manage', 'name' => 'Manage Boarding', 'description' => 'Allocate beds, record roll calls, and manage exeats'],
            ],
            'welfare' => [
                ['slug' => 'discipline.view', 'name' => 'View Discipline Records', 'description' => 'View student conduct and disciplinary cases'],
                ['slug' => 'discipline.manage', 'name' => 'Manage Discipline Records', 'description' => 'Record incidents, sanctions, and counseling referrals'],
                ['slug' => 'medical.view', 'name' => 'View Restricted Medical Records', 'description' => 'Access confidential student health and clinic records'],
                ['slug' => 'medical.manage', 'name' => 'Manage Medical Records', 'description' => 'Record clinic visits, allergies, and medication logs'],
            ],
            'communications' => [
                ['slug' => 'communications.view', 'name' => 'View Notices & Messages', 'description' => 'Read announcements, notices, and internal messages'],
                ['slug' => 'communications.manage', 'name' => 'Publish Announcements', 'description' => 'Create and target school-wide or group announcements'],
            ],
            'reports' => [
                ['slug' => 'reports.view', 'name' => 'Generate Reports', 'description' => 'Export authorized PDF, Excel, and CSV institutional reports'],
            ],
        ];
    }

    /**
     * Flat list of all permission definitions.
     *
     * @return list<array{module: string, slug: string, name: string, description: string}>
     */
    public static function all(): array
    {
        $items = [];
        foreach (self::catalog() as $module => $perms) {
            foreach ($perms as $perm) {
                $items[] = [
                    'module' => $module,
                    'slug' => $perm['slug'],
                    'name' => $perm['name'],
                    'description' => $perm['description'],
                ];
            }
        }
        return $items;
    }
}
