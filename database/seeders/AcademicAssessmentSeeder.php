<?php

namespace Database\Seeders;

use App\Models\AssessmentScheme;
use App\Models\AssessmentType;
use App\Models\EducationalLevel;
use App\Models\GradingScale;
use App\Models\GradingScaleDetail;
use App\Models\StaffPosition;
use Illuminate\Database\Seeder;

class AcademicAssessmentSeeder extends Seeder
{
    public function run(): void
    {
        $positions = [
            ['code' => 'HEAD', 'title' => 'Headmaster / Headmistress', 'category' => 'management'],
            ['code' => 'AHEAD_AC', 'title' => 'Assistant Headmaster (Academics)', 'category' => 'management'],
            ['code' => 'AHEAD_AD', 'title' => 'Assistant Headmaster (Administration)', 'category' => 'management'],
            ['code' => 'CLS_TCH', 'title' => 'Class Teacher', 'category' => 'teaching'],
            ['code' => 'SUB_TCH', 'title' => 'Subject Teacher', 'category' => 'teaching'],
            ['code' => 'EXAM_OFF', 'title' => 'Examination Officer', 'category' => 'teaching'],
            ['code' => 'ACCT', 'title' => 'Accountant', 'category' => 'non_teaching'],
            ['code' => 'BURSAR', 'title' => 'Bursar', 'category' => 'management'],
            ['code' => 'REG', 'title' => 'Registrar', 'category' => 'non_teaching'],
            ['code' => 'ADM_OFF', 'title' => 'Admissions Officer', 'category' => 'non_teaching'],
            ['code' => 'LIB', 'title' => 'Librarian', 'category' => 'non_teaching'],
            ['code' => 'NURSE', 'title' => 'School Nurse', 'category' => 'non_teaching'],
            ['code' => 'STORE', 'title' => 'Storekeeper', 'category' => 'non_teaching'],
            ['code' => 'HR_OFF', 'title' => 'Human Resource Officer', 'category' => 'non_teaching'],
        ];
        foreach ($positions as $pos) {
            StaffPosition::firstOrCreate(['code' => $pos['code']], $pos);
        }

        $types = [
            ['code' => 'EXER', 'name' => 'Class Exercise', 'category' => 'continuous_assessment', 'default_max_score' => 20],
            ['code' => 'HW', 'name' => 'Homework / Assignment', 'category' => 'continuous_assessment', 'default_max_score' => 20],
            ['code' => 'QUIZ', 'name' => 'Class Quiz', 'category' => 'continuous_assessment', 'default_max_score' => 20],
            ['code' => 'PROJ', 'name' => 'Project Work', 'category' => 'continuous_assessment', 'default_max_score' => 40],
            ['code' => 'MID', 'name' => 'Mid-Term Examination', 'category' => 'exam', 'default_max_score' => 100],
            ['code' => 'EOT', 'name' => 'End-of-Term Examination', 'category' => 'exam', 'default_max_score' => 100],
            ['code' => 'MOCK', 'name' => 'BECE / WASSCE Mock Exam', 'category' => 'mock', 'default_max_score' => 100],
            ['code' => 'KG_COMP', 'name' => 'KG Competency Observation', 'category' => 'competency', 'default_max_score' => 4],
        ];
        foreach ($types as $t) {
            AssessmentType::firstOrCreate(['code' => $t['code']], $t);
        }

        $kg = EducationalLevel::where('code', 'KG')->first();
        $pri = EducationalLevel::where('code', 'PRI')->first();
        $jhs = EducationalLevel::where('code', 'JHS')->first();
        $shs = EducationalLevel::where('code', 'SHS')->first();

        if ($kg) {
            AssessmentScheme::firstOrCreate(
                ['educational_level_id' => $kg->id, 'name' => 'KG Competency Assessment (Non-Ranked)'],
                [
                    'ca_weight_percent' => 100,
                    'exam_weight_percent' => 0,
                    'components_json' => ['observation' => 100],
                    'position_criteria' => 'none',
                    'is_default' => true,
                ]
            );
            $kgScale = GradingScale::firstOrCreate(
                ['educational_level_id' => $kg->id, 'name' => 'NaCCA KG Competency Scale'],
                ['scale_type' => 'competency', 'is_default' => true]
            );
            foreach ([
                ['grade_label' => 'Advanced', 'min_score' => 80, 'max_score' => 100, 'grade_point' => 4, 'remark' => 'Exceeds developmental expectation', 'sort_order' => 1],
                ['grade_label' => 'Proficient', 'min_score' => 60, 'max_score' => 79.99, 'grade_point' => 3, 'remark' => 'Meets expected competency', 'sort_order' => 2],
                ['grade_label' => 'Developing', 'min_score' => 40, 'max_score' => 59.99, 'grade_point' => 2, 'remark' => 'Approaching competency', 'sort_order' => 3],
                ['grade_label' => 'Emerging', 'min_score' => 0, 'max_score' => 39.99, 'grade_point' => 1, 'remark' => 'Needs guided support', 'sort_order' => 4],
            ] as $row) {
                GradingScaleDetail::firstOrCreate(['grading_scale_id' => $kgScale->id, 'grade_label' => $row['grade_label']], $row);
            }
        }

        foreach (array_filter([$pri, $jhs]) as $lvl) {
            AssessmentScheme::firstOrCreate(
                ['educational_level_id' => $lvl->id, 'name' => "{$lvl->name} NaCCA 40/60 Scheme"],
                [
                    'ca_weight_percent' => 40,
                    'exam_weight_percent' => 60,
                    'components_json' => ['exercises' => 10, 'homework' => 10, 'project' => 10, 'midterm' => 10, 'exam' => 60],
                    'position_criteria' => 'total_marks',
                    'is_default' => true,
                ]
            );
        }

        if ($pri) {
            $priScale = GradingScale::firstOrCreate(
                ['educational_level_id' => $pri->id, 'name' => 'Primary Standard Grading Scale'],
                ['scale_type' => 'percentage', 'is_default' => true]
            );
            foreach ([
                ['grade_label' => 'A', 'min_score' => 80, 'max_score' => 100, 'grade_point' => 4.0, 'remark' => 'Excellent', 'sort_order' => 1],
                ['grade_label' => 'B', 'min_score' => 70, 'max_score' => 79.99, 'grade_point' => 3.5, 'remark' => 'Very Good', 'sort_order' => 2],
                ['grade_label' => 'C', 'min_score' => 60, 'max_score' => 69.99, 'grade_point' => 3.0, 'remark' => 'Good', 'sort_order' => 3],
                ['grade_label' => 'D', 'min_score' => 50, 'max_score' => 59.99, 'grade_point' => 2.0, 'remark' => 'Pass', 'sort_order' => 4],
                ['grade_label' => 'E', 'min_score' => 40, 'max_score' => 49.99, 'grade_point' => 1.0, 'remark' => 'Weak Pass', 'sort_order' => 5],
                ['grade_label' => 'F', 'min_score' => 0, 'max_score' => 39.99, 'grade_point' => 0.0, 'remark' => 'Fail', 'sort_order' => 6],
            ] as $row) {
                GradingScaleDetail::firstOrCreate(['grading_scale_id' => $priScale->id, 'grade_label' => $row['grade_label']], $row);
            }
        }

        if ($jhs) {
            $beceScale = GradingScale::firstOrCreate(
                ['educational_level_id' => $jhs->id, 'name' => 'Ghana BECE 1–9 Grading Scale'],
                ['scale_type' => 'bece', 'is_default' => true]
            );
            foreach ([
                ['grade_label' => '1', 'min_score' => 80, 'max_score' => 100, 'grade_point' => 1, 'remark' => 'Highest', 'sort_order' => 1],
                ['grade_label' => '2', 'min_score' => 70, 'max_score' => 79.99, 'grade_point' => 2, 'remark' => 'Higher', 'sort_order' => 2],
                ['grade_label' => '3', 'min_score' => 65, 'max_score' => 69.99, 'grade_point' => 3, 'remark' => 'High', 'sort_order' => 3],
                ['grade_label' => '4', 'min_score' => 60, 'max_score' => 64.99, 'grade_point' => 4, 'remark' => 'High Average', 'sort_order' => 4],
                ['grade_label' => '5', 'min_score' => 55, 'max_score' => 59.99, 'grade_point' => 5, 'remark' => 'Average', 'sort_order' => 5],
                ['grade_label' => '6', 'min_score' => 50, 'max_score' => 54.99, 'grade_point' => 6, 'remark' => 'Low Average', 'sort_order' => 6],
                ['grade_label' => '7', 'min_score' => 45, 'max_score' => 49.99, 'grade_point' => 7, 'remark' => 'Low', 'sort_order' => 7],
                ['grade_label' => '8', 'min_score' => 35, 'max_score' => 44.99, 'grade_point' => 8, 'remark' => 'Lower', 'sort_order' => 8],
                ['grade_label' => '9', 'min_score' => 0, 'max_score' => 34.99, 'grade_point' => 9, 'remark' => 'Lowest', 'sort_order' => 9],
            ] as $row) {
                GradingScaleDetail::firstOrCreate(['grading_scale_id' => $beceScale->id, 'grade_label' => $row['grade_label']], $row);
            }
        }

        if ($shs) {
            AssessmentScheme::firstOrCreate(
                ['educational_level_id' => $shs->id, 'name' => 'SHS WASSCE 30/70 Scheme'],
                [
                    'ca_weight_percent' => 30,
                    'exam_weight_percent' => 70,
                    'components_json' => ['sba' => 30, 'exam' => 70],
                    'position_criteria' => 'total_marks',
                    'is_default' => true,
                ]
            );
            $wassceScale = GradingScale::firstOrCreate(
                ['educational_level_id' => $shs->id, 'name' => 'Ghana WASSCE A1–F9 Grading Scale'],
                ['scale_type' => 'wassce', 'is_default' => true]
            );
            foreach ([
                ['grade_label' => 'A1', 'min_score' => 75, 'max_score' => 100, 'grade_point' => 1, 'remark' => 'Excellent', 'sort_order' => 1],
                ['grade_label' => 'B2', 'min_score' => 70, 'max_score' => 74.99, 'grade_point' => 2, 'remark' => 'Very Good', 'sort_order' => 2],
                ['grade_label' => 'B3', 'min_score' => 65, 'max_score' => 69.99, 'grade_point' => 3, 'remark' => 'Good', 'sort_order' => 3],
                ['grade_label' => 'C4', 'min_score' => 60, 'max_score' => 64.99, 'grade_point' => 4, 'remark' => 'Credit', 'sort_order' => 4],
                ['grade_label' => 'C5', 'min_score' => 55, 'max_score' => 59.99, 'grade_point' => 5, 'remark' => 'Credit', 'sort_order' => 5],
                ['grade_label' => 'C6', 'min_score' => 50, 'max_score' => 54.99, 'grade_point' => 6, 'remark' => 'Credit', 'sort_order' => 6],
                ['grade_label' => 'D7', 'min_score' => 45, 'max_score' => 49.99, 'grade_point' => 7, 'remark' => 'Pass', 'sort_order' => 7],
                ['grade_label' => 'E8', 'min_score' => 40, 'max_score' => 44.99, 'grade_point' => 8, 'remark' => 'Pass', 'sort_order' => 8],
                ['grade_label' => 'F9', 'min_score' => 0, 'max_score' => 39.99, 'grade_point' => 9, 'remark' => 'Fail', 'sort_order' => 9],
            ] as $row) {
                GradingScaleDetail::firstOrCreate(['grading_scale_id' => $wassceScale->id, 'grade_label' => $row['grade_label']], $row);
            }
        }
    }
}
