<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\Classroom;
use App\Models\ClassStream;
use App\Models\Department;
use App\Models\EducationalLevel;
use App\Models\GraduationRequirement;
use App\Models\House;
use App\Models\Period;
use App\Models\Programme;
use App\Models\PromotionRule;
use App\Models\School;
use App\Models\SchoolCalendar;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\SubjectCategory;
use App\Models\SystemSetting;
use App\Models\Term;
use Illuminate\Database\Seeder;

class SchoolStructureSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::firstOrCreate(
            ['registration_code' => 'SMS-INT-001'],
            [
                'name' => 'EduCore International Academy',
                'short_name' => 'EIA',
                'motto' => 'Excellence, Integrity and Service',
                'curriculum_type' => 'ghana_nacca',
                'email' => 'office@educore.local',
                'phone' => '+233 30 000 0000',
                'address' => 'P.O. Box AC 100, Accra, Ghana',
                'digital_gps_address' => 'GA-100-0001',
                'currency_code' => 'GHS',
                'currency_symbol' => 'GH₵',
                'boarding_enabled' => true,
                'transport_enabled' => true,
            ]
        );

        $campus = Campus::firstOrCreate(
            ['school_id' => $school->id, 'code' => 'MAIN'],
            [
                'name' => 'Main Campus',
                'address' => $school->address,
                'phone' => $school->phone,
                'is_main' => true,
                'is_active' => true,
            ]
        );

        $defaultSettings = [
            ['group_name' => 'security', 'setting_key' => 'session_timeout_minutes', 'setting_value' => '30', 'value_type' => 'integer', 'description' => 'Automatic inactivity logout threshold in minutes'],
            ['group_name' => 'security', 'setting_key' => 'max_login_attempts', 'setting_value' => '5', 'value_type' => 'integer', 'description' => 'Failed login attempts before temporary lockout'],
            ['group_name' => 'security', 'setting_key' => 'lockout_duration_minutes', 'setting_value' => '15', 'value_type' => 'integer', 'description' => 'Account lockout duration in minutes'],
            ['group_name' => 'academic', 'setting_key' => 'position_ranking_method', 'setting_value' => 'total_marks', 'value_type' => 'string', 'description' => 'Ranking method: total_marks or average'],
            ['group_name' => 'identifiers', 'setting_key' => 'student_id_prefix', 'setting_value' => 'EIA-STU', 'value_type' => 'string', 'description' => 'Prefix for permanent student ID numbers'],
            ['group_name' => 'identifiers', 'setting_key' => 'admission_no_prefix', 'setting_value' => 'ADM', 'value_type' => 'string', 'description' => 'Prefix for admission numbers'],
            ['group_name' => 'identifiers', 'setting_key' => 'staff_id_prefix', 'setting_value' => 'EIA-STF', 'value_type' => 'string', 'description' => 'Prefix for staff ID numbers'],
            ['group_name' => 'identifiers', 'setting_key' => 'receipt_no_prefix', 'setting_value' => 'RCP', 'value_type' => 'string', 'description' => 'Prefix for official fee payment receipts'],
            ['group_name' => 'backup', 'setting_key' => 'backup_storage_path', 'setting_value' => storage_path('app/backups'), 'value_type' => 'path', 'description' => 'Primary local or mounted external backup directory'],
            ['group_name' => 'backup', 'setting_key' => 'backup_schedule_time', 'setting_value' => '17:30', 'value_type' => 'string', 'description' => 'Daily local backup schedule time (24h)'],
            ['group_name' => 'modules', 'setting_key' => 'boarding_module_enabled', 'setting_value' => '1', 'value_type' => 'boolean', 'description' => 'Enable or disable boarding house operations'],
            ['group_name' => 'modules', 'setting_key' => 'transport_module_enabled', 'setting_value' => '1', 'value_type' => 'boolean', 'description' => 'Enable or disable school bus & transport operations'],
        ];

        foreach ($defaultSettings as $setting) {
            SystemSetting::firstOrCreate(
                ['setting_key' => $setting['setting_key']],
                $setting
            );
        }

        // Academic Year & Terms
        $year = AcademicYear::firstOrCreate(
            ['code' => '2026-2027'],
            [
                'name' => '2026/2027 Academic Year',
                'start_date' => '2026-09-07',
                'end_date' => '2027-07-30',
                'is_current' => true,
                'status' => 'active',
            ]
        );

        $terms = [
            ['term_number' => 1, 'name' => 'First Term', 'start_date' => '2026-09-07', 'end_date' => '2026-12-18', 'next_reopening_date' => '2027-01-11', 'is_current' => true, 'status' => 'active'],
            ['term_number' => 2, 'name' => 'Second Term', 'start_date' => '2027-01-11', 'end_date' => '2027-04-09', 'next_reopening_date' => '2027-05-03', 'is_current' => false, 'status' => 'planned'],
            ['term_number' => 3, 'name' => 'Third Term', 'start_date' => '2027-05-03', 'end_date' => '2027-07-30', 'next_reopening_date' => '2027-09-06', 'is_current' => false, 'status' => 'planned'],
        ];

        $term1 = null;
        foreach ($terms as $t) {
            $term = Term::firstOrCreate(
                ['academic_year_id' => $year->id, 'term_number' => $t['term_number']],
                $t
            );
            if ($t['term_number'] === 1) {
                $term1 = $term;
            }
        }

        if ($term1) {
            SchoolCalendar::firstOrCreate(
                ['academic_year_id' => $year->id, 'title' => 'First Term End-of-Term Examinations'],
                [
                    'term_id' => $term1->id,
                    'event_type' => 'exam',
                    'start_date' => '2026-12-07',
                    'end_date' => '2026-12-15',
                    'description' => 'School-wide end of term examinations across Primary, JHS, and SHS.',
                ]
            );
        }

        // Departments
        $deptDefs = [
            ['code' => 'LANG', 'name' => 'Languages Department', 'type' => 'academic'],
            ['code' => 'MATH', 'name' => 'Mathematics Department', 'type' => 'academic'],
            ['code' => 'SCI', 'name' => 'Science Department', 'type' => 'academic'],
            ['code' => 'HUM', 'name' => 'Humanities & Social Sciences', 'type' => 'academic'],
            ['code' => 'ICT', 'name' => 'Computing & ICT Department', 'type' => 'academic'],
            ['code' => 'TVET', 'name' => 'Vocational & Technical Department', 'type' => 'academic'],
            ['code' => 'KG', 'name' => 'Early Childhood Department', 'type' => 'academic'],
            ['code' => 'ADMIN', 'name' => 'Central Administration', 'type' => 'administrative'],
            ['code' => 'FIN', 'name' => 'Accounts & Finance Office', 'type' => 'administrative'],
            ['code' => 'WELF', 'name' => 'Library, Health & Welfare', 'type' => 'support'],
        ];

        $depts = [];
        foreach ($deptDefs as $d) {
            $depts[$d['code']] = Department::firstOrCreate(['code' => $d['code']], $d);
        }

        // Educational Levels
        $levelsData = [
            ['code' => 'KG', 'name' => 'Kindergarten', 'category' => 'kindergarten', 'sort_order' => 1, 'grading_mode' => 'competency', 'has_programmes' => false, 'description' => 'Pre-primary competency-based early childhood level'],
            ['code' => 'PRI', 'name' => 'Primary School', 'category' => 'primary', 'sort_order' => 2, 'grading_mode' => 'numerical', 'has_programmes' => false, 'description' => 'NaCCA Primary 1 to Primary 6'],
            ['code' => 'JHS', 'name' => 'Junior High School', 'category' => 'jhs', 'sort_order' => 3, 'grading_mode' => 'bece', 'has_programmes' => false, 'description' => 'NaCCA JHS 1 to JHS 3 with BECE readiness'],
            ['code' => 'SHS', 'name' => 'Senior High School', 'category' => 'shs', 'sort_order' => 4, 'grading_mode' => 'wassce', 'has_programmes' => true, 'description' => 'SHS 1 to SHS 3 programmes with WASSCE readiness'],
        ];

        $levels = [];
        foreach ($levelsData as $lvl) {
            $levels[$lvl['code']] = EducationalLevel::firstOrCreate(['code' => $lvl['code']], $lvl);
        }

        // SHS Programmes
        $programmesData = [
            ['code' => 'SCI', 'name' => 'General Science'],
            ['code' => 'ARTS', 'name' => 'General Arts'],
            ['code' => 'BUS', 'name' => 'Business'],
            ['code' => 'VARTS', 'name' => 'Visual Arts'],
            ['code' => 'HECON', 'name' => 'Home Economics'],
            ['code' => 'TECH', 'name' => 'Technical / TVET'],
        ];

        $programmes = [];
        foreach ($programmesData as $p) {
            $programmes[$p['code']] = Programme::firstOrCreate(
                ['code' => $p['code']],
                ['educational_level_id' => $levels['SHS']->id, 'name' => $p['name']]
            );
        }

        // Classes (KG1 - SHS3) with sequential next_class_id
        $classDefs = [
            ['level' => 'KG', 'code' => 'KG1', 'name' => 'KG 1', 'seq' => 1, 'terminal' => false],
            ['level' => 'KG', 'code' => 'KG2', 'name' => 'KG 2', 'seq' => 2, 'terminal' => false],
            ['level' => 'PRI', 'code' => 'P1', 'name' => 'Primary 1', 'seq' => 3, 'terminal' => false],
            ['level' => 'PRI', 'code' => 'P2', 'name' => 'Primary 2', 'seq' => 4, 'terminal' => false],
            ['level' => 'PRI', 'code' => 'P3', 'name' => 'Primary 3', 'seq' => 5, 'terminal' => false],
            ['level' => 'PRI', 'code' => 'P4', 'name' => 'Primary 4', 'seq' => 6, 'terminal' => false],
            ['level' => 'PRI', 'code' => 'P5', 'name' => 'Primary 5', 'seq' => 7, 'terminal' => false],
            ['level' => 'PRI', 'code' => 'P6', 'name' => 'Primary 6', 'seq' => 8, 'terminal' => false],
            ['level' => 'JHS', 'code' => 'JHS1', 'name' => 'JHS 1', 'seq' => 9, 'terminal' => false],
            ['level' => 'JHS', 'code' => 'JHS2', 'name' => 'JHS 2', 'seq' => 10, 'terminal' => false],
            ['level' => 'JHS', 'code' => 'JHS3', 'name' => 'JHS 3', 'seq' => 11, 'terminal' => true],
            ['level' => 'SHS', 'code' => 'SHS1', 'name' => 'SHS 1', 'seq' => 12, 'terminal' => false],
            ['level' => 'SHS', 'code' => 'SHS2', 'name' => 'SHS 2', 'seq' => 13, 'terminal' => false],
            ['level' => 'SHS', 'code' => 'SHS3', 'name' => 'SHS 3', 'seq' => 14, 'terminal' => true],
        ];

        $classModels = [];
        foreach ($classDefs as $cd) {
            $classModels[$cd['code']] = SchoolClass::firstOrCreate(
                ['code' => $cd['code']],
                [
                    'educational_level_id' => $levels[$cd['level']]->id,
                    'name' => $cd['name'],
                    'sequence_order' => $cd['seq'],
                    'capacity' => 40,
                    'is_terminal_class' => $cd['terminal'],
                ]
            );
        }

        // Link progression chain
        $orderedCodes = array_column($classDefs, 'code');
        for ($i = 0; $i < count($orderedCodes) - 1; $i++) {
            $current = $classModels[$orderedCodes[$i]];
            $next = $classModels[$orderedCodes[$i + 1]];
            if ($current->next_class_id === null) {
                $current->update(['next_class_id' => $next->id]);
            }
        }

        // Default Streams (Arm A for KG-JHS; General Science/Arts/Business arms for SHS)
        foreach ($classModels as $code => $cls) {
            if (str_starts_with($code, 'SHS')) {
                foreach (['SCI' => 'Science', 'ARTS' => 'Arts', 'BUS' => 'Business'] as $pCode => $armName) {
                    ClassStream::firstOrCreate(
                        ['code' => "{$code}-{$pCode}"],
                        [
                            'class_id' => $cls->id,
                            'campus_id' => $campus->id,
                            'programme_id' => $programmes[$pCode]->id,
                            'name' => $armName,
                            'capacity' => 40,
                        ]
                    );
                }
            } else {
                foreach (['A', 'B'] as $arm) {
                    ClassStream::firstOrCreate(
                        ['code' => "{$code}-{$arm}"],
                        [
                            'class_id' => $cls->id,
                            'campus_id' => $campus->id,
                            'name' => "Arm {$arm}",
                            'capacity' => 35,
                        ]
                    );
                }
            }
        }

        // Subject Categories & Core/Elective Subjects (NaCCA / BECE / WASSCE)
        $catCore = SubjectCategory::firstOrCreate(['code' => 'CORE'], ['name' => 'Core Subjects', 'is_core' => true]);
        $catElective = SubjectCategory::firstOrCreate(['code' => 'ELEC'], ['name' => 'Elective Subjects', 'is_core' => false]);
        $catKg = SubjectCategory::firstOrCreate(['code' => 'KG_AREA'], ['name' => 'Early Years Learning Areas', 'is_core' => true]);

        $subjectsData = [
            ['code' => 'ENG', 'name' => 'English Language', 'short_name' => 'English', 'dept' => 'LANG', 'cat' => $catCore->id, 'elective' => false],
            ['code' => 'MATH', 'name' => 'Mathematics', 'short_name' => 'Maths', 'dept' => 'MATH', 'cat' => $catCore->id, 'elective' => false],
            ['code' => 'INT_SCI', 'name' => 'Integrated Science', 'short_name' => 'Science', 'dept' => 'SCI', 'cat' => $catCore->id, 'elective' => false],
            ['code' => 'SOC_ST', 'name' => 'Social Studies', 'short_name' => 'Social St.', 'dept' => 'HUM', 'cat' => $catCore->id, 'elective' => false],
            ['code' => 'COMP', 'name' => 'Computing & ICT', 'short_name' => 'Computing', 'dept' => 'ICT', 'cat' => $catCore->id, 'elective' => false],
            ['code' => 'RME', 'name' => 'Religious & Moral Education', 'short_name' => 'R.M.E.', 'dept' => 'HUM', 'cat' => $catCore->id, 'elective' => false],
            ['code' => 'GHL', 'name' => 'Ghanaian Language', 'short_name' => 'Gh. Lang', 'dept' => 'LANG', 'cat' => $catCore->id, 'elective' => false],
            ['code' => 'FREN', 'name' => 'French', 'short_name' => 'French', 'dept' => 'LANG', 'cat' => $catElective->id, 'elective' => true],
            ['code' => 'CAD', 'name' => 'Creative Arts & Design', 'short_name' => 'Creative Arts', 'dept' => 'TVET', 'cat' => $catCore->id, 'elective' => false],
            ['code' => 'CTEC', 'name' => 'Career Technology', 'short_name' => 'Career Tech', 'dept' => 'TVET', 'cat' => $catCore->id, 'elective' => false],
            ['code' => 'PHY', 'name' => 'Physics', 'short_name' => 'Physics', 'dept' => 'SCI', 'cat' => $catElective->id, 'elective' => true],
            ['code' => 'CHEM', 'name' => 'Chemistry', 'short_name' => 'Chemistry', 'dept' => 'SCI', 'cat' => $catElective->id, 'elective' => true],
            ['code' => 'BIO', 'name' => 'Biology', 'short_name' => 'Biology', 'dept' => 'SCI', 'cat' => $catElective->id, 'elective' => true],
            ['code' => 'EMATH', 'name' => 'Elective Mathematics', 'short_name' => 'Add. Maths', 'dept' => 'MATH', 'cat' => $catElective->id, 'elective' => true],
            ['code' => 'ECON', 'name' => 'Economics', 'short_name' => 'Economics', 'dept' => 'HUM', 'cat' => $catElective->id, 'elective' => true],
            ['code' => 'GOVT', 'name' => 'Government', 'short_name' => 'Government', 'dept' => 'HUM', 'cat' => $catElective->id, 'elective' => true],
            ['code' => 'LIT', 'name' => 'Literature-in-English', 'short_name' => 'Literature', 'dept' => 'LANG', 'cat' => $catElective->id, 'elective' => true],
            ['code' => 'FIN_ACC', 'name' => 'Financial Accounting', 'short_name' => 'Accounting', 'dept' => 'HUM', 'cat' => $catElective->id, 'elective' => true],
            ['code' => 'BUS_MGT', 'name' => 'Business Management', 'short_name' => 'Bus. Mgt', 'dept' => 'HUM', 'cat' => $catElective->id, 'elective' => true],
            ['code' => 'KG_LIT', 'name' => 'Language & Literacy (KG)', 'short_name' => 'Literacy', 'dept' => 'KG', 'cat' => $catKg->id, 'elective' => false],
            ['code' => 'KG_NUM', 'name' => 'Numeracy (KG)', 'short_name' => 'Numeracy', 'dept' => 'KG', 'cat' => $catKg->id, 'elective' => false],
            ['code' => 'KG_OWOP', 'name' => 'Our World Our People (KG)', 'short_name' => 'OWOP', 'dept' => 'KG', 'cat' => $catKg->id, 'elective' => false],
        ];

        $subjectModels = [];
        foreach ($subjectsData as $s) {
            $subjectModels[$s['code']] = Subject::firstOrCreate(
                ['code' => $s['code']],
                [
                    'department_id' => $depts[$s['dept']]->id,
                    'subject_category_id' => $s['cat'],
                    'name' => $s['name'],
                    'short_name' => $s['short_name'],
                    'is_elective' => $s['elective'],
                ]
            );
        }

        // Link SHS Programme Combinations
        $programmeMap = [
            'SCI' => ['ENG' => true, 'MATH' => true, 'INT_SCI' => true, 'SOC_ST' => true, 'PHY' => false, 'CHEM' => false, 'BIO' => false, 'EMATH' => false],
            'ARTS' => ['ENG' => true, 'MATH' => true, 'INT_SCI' => true, 'SOC_ST' => true, 'ECON' => false, 'GOVT' => false, 'LIT' => false, 'FREN' => false],
            'BUS' => ['ENG' => true, 'MATH' => true, 'INT_SCI' => true, 'SOC_ST' => true, 'FIN_ACC' => false, 'BUS_MGT' => false, 'ECON' => false, 'EMATH' => false],
        ];

        foreach ($programmeMap as $pCode => $subjRules) {
            $syncData = [];
            foreach ($subjRules as $sCode => $isCore) {
                $syncData[$subjectModels[$sCode]->id] = [
                    'is_core' => $isCore,
                    'combination_group' => $isCore ? 'WASSCE Core' : "{$programmes[$pCode]->name} Elective",
                ];
            }
            $programmes[$pCode]->subjects()->syncWithoutDetaching($syncData);
        }

        // Periods & Classrooms
        $periods = [
            ['period_number' => 1, 'name' => 'Period 1', 'start_time' => '08:00:00', 'end_time' => '08:45:00', 'is_break' => false],
            ['period_number' => 2, 'name' => 'Period 2', 'start_time' => '08:45:00', 'end_time' => '09:30:00', 'is_break' => false],
            ['period_number' => 3, 'name' => 'Morning Break', 'start_time' => '09:30:00', 'end_time' => '10:00:00', 'is_break' => true],
            ['period_number' => 4, 'name' => 'Period 3', 'start_time' => '10:00:00', 'end_time' => '10:45:00', 'is_break' => false],
            ['period_number' => 5, 'name' => 'Period 4', 'start_time' => '10:45:00', 'end_time' => '11:30:00', 'is_break' => false],
            ['period_number' => 6, 'name' => 'Lunch Break', 'start_time' => '11:30:00', 'end_time' => '12:15:00', 'is_break' => true],
            ['period_number' => 7, 'name' => 'Period 5', 'start_time' => '12:15:00', 'end_time' => '13:00:00', 'is_break' => false],
            ['period_number' => 8, 'name' => 'Period 6', 'start_time' => '13:00:00', 'end_time' => '13:45:00', 'is_break' => false],
        ];
        foreach ($periods as $per) {
            Period::firstOrCreate(['period_number' => $per['period_number']], $per);
        }

        Classroom::firstOrCreate(['room_code' => 'BLK-A-101'], [
            'campus_id' => $campus->id,
            'name' => 'Block A Room 101',
            'building' => 'Academic Block A',
            'capacity' => 45,
            'room_type' => 'classroom',
        ]);
        Classroom::firstOrCreate(['room_code' => 'LAB-ICT-01'], [
            'campus_id' => $campus->id,
            'name' => 'Central ICT Laboratory',
            'building' => 'Science & ICT Wing',
            'capacity' => 40,
            'room_type' => 'ict',
        ]);

        // Promotion Rules & Graduation Requirements
        foreach ($levels as $code => $lvl) {
            PromotionRule::firstOrCreate(
                ['educational_level_id' => $lvl->id, 'name' => "{$lvl->name} Standard Promotion Policy"],
                [
                    'min_average_score' => $code === 'KG' ? 0.00 : 50.00,
                    'min_attendance_percent' => 75.00,
                    'max_failed_subjects' => $code === 'KG' ? 0 : 2,
                    'require_core_pass' => $code !== 'KG',
                    'auto_recommend' => true,
                    'notes' => $code === 'KG' ? 'Age and developmental competency progression.' : 'Minimum average, attendance, and core subject pass criteria.',
                ]
            );
        }

        GraduationRequirement::firstOrCreate(
            ['educational_level_id' => $levels['JHS']->id, 'name' => 'JHS Completion & BECE Clearance'],
            [
                'terminal_class_id' => $classModels['JHS3']->id,
                'min_overall_average' => 50.00,
                'min_attendance_percent' => 75.00,
                'require_fee_clearance' => true,
                'require_library_clearance' => true,
                'certificate_title' => 'Junior High School Completion Testimonial',
            ]
        );

        GraduationRequirement::firstOrCreate(
            ['educational_level_id' => $levels['SHS']->id, 'name' => 'SHS Graduation & WASSCE Clearance'],
            [
                'terminal_class_id' => $classModels['SHS3']->id,
                'min_overall_average' => 50.00,
                'min_attendance_percent' => 75.00,
                'require_fee_clearance' => true,
                'require_library_clearance' => true,
                'certificate_title' => 'Senior High School Graduation Certificate',
            ]
        );

        foreach ([
            ['code' => 'RED', 'name' => 'Unity House (Red)', 'color_hex' => '#b91c1c'],
            ['code' => 'BLUE', 'name' => 'Wisdom House (Blue)', 'color_hex' => '#1d4ed8'],
            ['code' => 'GREEN', 'name' => 'Integrity House (Green)', 'color_hex' => '#15803d'],
            ['code' => 'GOLD', 'name' => 'Excellence House (Gold)', 'color_hex' => '#b45309'],
        ] as $house) {
            House::firstOrCreate(['code' => $house['code']], $house);
        }
    }
}
