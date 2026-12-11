<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Attendance
        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('term_id')->constrained('terms')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('stream_id')->nullable()->constrained('class_streams')->nullOnDelete();
            $table->date('attendance_date');
            $table->foreignId('marked_by')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('total_present')->default(0);
            $table->unsignedSmallInteger('total_absent')->default(0);
            $table->boolean('is_locked')->default(false);
            $table->timestamps();

            $table->unique(['class_id', 'stream_id', 'attendance_date'], 'uq_att_session');
        });

        Schema::create('student_attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_session_id')->constrained('attendance_sessions')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->date('attendance_date');
            $table->enum('status', ['present', 'absent', 'late', 'excused', 'sick_leave']);
            $table->string('remarks', 200)->nullable();
            $table->foreignId('marked_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['attendance_session_id', 'student_id'], 'uq_student_att_session');
            $table->index(['student_id', 'attendance_date']);
        });

        Schema::create('staff_attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->date('attendance_date');
            $table->time('check_in_time')->nullable();
            $table->time('check_out_time')->nullable();
            $table->enum('status', ['present', 'absent', 'late', 'on_leave', 'official_duty']);
            $table->string('remarks', 200)->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['staff_id', 'attendance_date']);
        });

        Schema::create('attendance_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_attendance_id')->constrained('student_attendance')->cascadeOnDelete();
            $table->string('previous_status', 30);
            $table->string('new_status', 30);
            $table->text('reason');
            $table->foreignId('corrected_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index('student_attendance_id');
        });

        // Examinations & Grading
        Schema::create('assessment_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('code', 20)->unique();
            $table->enum('category', ['continuous_assessment', 'exam', 'competency', 'mock']);
            $table->decimal('default_max_score', 6, 2)->default(100.00);
            $table->timestamps();
        });

        Schema::create('assessment_schemes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('educational_level_id')->constrained('educational_levels')->cascadeOnDelete();
            $table->string('name', 100);
            $table->decimal('ca_weight_percent', 5, 2)->default(40.00);
            $table->decimal('exam_weight_percent', 5, 2)->default(60.00);
            $table->json('components_json');
            $table->enum('position_criteria', ['total_marks', 'average', 'none'])->default('total_marks');
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index('educational_level_id');
        });

        Schema::create('grading_scales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('educational_level_id')->nullable()->constrained('educational_levels')->nullOnDelete();
            $table->string('name', 100);
            $table->enum('scale_type', ['competency', 'percentage', 'bece', 'wassce']);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('grading_scale_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grading_scale_id')->constrained('grading_scales')->cascadeOnDelete();
            $table->string('grade_label', 20);
            $table->decimal('min_score', 5, 2)->nullable();
            $table->decimal('max_score', 5, 2)->nullable();
            $table->decimal('grade_point', 4, 2)->nullable();
            $table->string('remark', 80);
            $table->unsignedTinyInteger('sort_order');
            $table->timestamps();

            $table->index('grading_scale_id');
        });

        Schema::create('examinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('term_id')->constrained('terms')->restrictOnDelete();
            $table->foreignId('educational_level_id')->constrained('educational_levels')->restrictOnDelete();
            $table->foreignId('assessment_scheme_id')->constrained('assessment_schemes')->restrictOnDelete();
            $table->foreignId('grading_scale_id')->constrained('grading_scales')->restrictOnDelete();
            $table->string('name', 150);
            $table->enum('exam_type', ['midterm', 'end_of_term', 'mock', 'bece_prep', 'wassce_prep']);
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['draft', 'open_for_entry', 'submitted', 'approved', 'published'])->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['academic_year_id', 'term_id', 'status']);
        });

        Schema::create('examination_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examination_id')->constrained('examinations')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->date('exam_date')->nullable();
            $table->time('start_time')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->decimal('max_ca_score', 6, 2)->default(40.00);
            $table->decimal('max_exam_score', 6, 2)->default(60.00);
            $table->enum('verification_status', ['pending', 'entered', 'verified', 'approved'])->default('pending');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['examination_id', 'class_id', 'subject_id'], 'uq_exam_class_subj');
        });

        Schema::create('student_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('term_id')->constrained('terms')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('assessment_type_id')->constrained('assessment_types')->restrictOnDelete();
            $table->string('title', 120);
            $table->decimal('score', 6, 2);
            $table->decimal('max_score', 6, 2);
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['student_id', 'term_id', 'subject_id']);
        });

        Schema::create('student_marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examination_id')->constrained('examinations')->cascadeOnDelete();
            $table->foreignId('examination_subject_id')->constrained('examination_subjects')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->decimal('ca_score', 6, 2)->default(0.00);
            $table->decimal('exam_score', 6, 2)->default(0.00);
            $table->decimal('total_score', 6, 2)->default(0.00);
            $table->string('competency_level', 40)->nullable();
            $table->string('grade_label', 20)->nullable();
            $table->string('remark', 80)->nullable();
            $table->unsignedSmallInteger('subject_position')->nullable();
            $table->boolean('is_absent')->default(false);
            $table->foreignId('entered_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['examination_id', 'student_id', 'subject_id'], 'uq_exam_student_subj');
            $table->index(['class_id', 'subject_id']);
        });

        Schema::create('result_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examination_id')->constrained('examinations')->cascadeOnDelete();
            $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->enum('stage', ['subject_teacher', 'exam_officer', 'asst_head_academic', 'headmaster']);
            $table->enum('decision', ['approved', 'returned']);
            $table->text('comments')->nullable();
            $table->foreignId('acted_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('acted_at')->useCurrent();

            $table->index(['examination_id', 'stage']);
        });

        Schema::create('report_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examination_id')->constrained('examinations')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->decimal('total_marks', 8, 2)->nullable();
            $table->decimal('average_score', 6, 2)->nullable();
            $table->unsignedSmallInteger('class_position')->nullable();
            $table->unsignedSmallInteger('class_size')->nullable();
            $table->unsignedSmallInteger('attendance_days')->default(0);
            $table->unsignedSmallInteger('attendance_present')->default(0);
            $table->string('conduct', 100)->nullable();
            $table->string('interest', 100)->nullable();
            $table->foreignId('promoted_to_class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->boolean('is_published')->default(false);
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();

            $table->unique(['examination_id', 'student_id']);
        });

        Schema::create('report_card_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_card_id')->constrained('report_cards')->cascadeOnDelete();
            $table->enum('author_role', ['class_teacher', 'house_master', 'headmaster']);
            $table->text('comment');
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['report_card_id', 'author_role']);
        });

        Schema::create('student_promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('from_academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('to_academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('from_class_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('to_class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->enum('decision', ['promoted', 'repeated', 'probation', 'graduated', 'withdrawn']);
            $table->foreignId('recommended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'from_academic_year_id'], 'uq_student_promo_year');
        });

        Schema::create('academic_transcripts', function (Blueprint $table) {
            $table->id();
            $table->string('transcript_no', 40)->unique();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('from_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('to_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('generated_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('snapshot_json');
            $table->timestamp('issued_at')->useCurrent();

            $table->index('student_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_transcripts');
        Schema::dropIfExists('student_promotions');
        Schema::dropIfExists('report_card_comments');
        Schema::dropIfExists('report_cards');
        Schema::dropIfExists('result_approvals');
        Schema::dropIfExists('student_marks');
        Schema::dropIfExists('student_assessments');
        Schema::dropIfExists('examination_subjects');
        Schema::dropIfExists('examinations');
        Schema::dropIfExists('grading_scale_details');
        Schema::dropIfExists('grading_scales');
        Schema::dropIfExists('assessment_schemes');
        Schema::dropIfExists('assessment_types');
        Schema::dropIfExists('attendance_corrections');
        Schema::dropIfExists('staff_attendance');
        Schema::dropIfExists('student_attendance');
        Schema::dropIfExists('attendance_sessions');
    }
};
