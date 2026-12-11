<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('programme_id')->nullable()->constrained('programmes')->nullOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->boolean('is_compulsory')->default(true);
            $table->unsignedTinyInteger('periods_per_week')->default(4);
            $table->timestamps();

            $table->unique(['class_id', 'subject_id', 'programme_id', 'academic_year_id'], 'uq_class_subj_prog_year');
        });

        Schema::create('teacher_subject_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('term_id')->nullable()->constrained('terms')->nullOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('stream_id')->nullable()->constrained('class_streams')->nullOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['staff_id', 'academic_year_id', 'class_id', 'stream_id', 'subject_id'], 'uq_teacher_subj_assign');
        });

        Schema::create('class_teacher_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('stream_id')->nullable()->constrained('class_streams')->nullOnDelete();
            $table->boolean('is_assistant')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['academic_year_id', 'class_id', 'stream_id', 'is_assistant'], 'uq_class_teacher_assign');
        });

        Schema::create('lesson_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('staff')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('term_id')->constrained('terms')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->unsignedTinyInteger('week_number');
            $table->string('topic', 180);
            $table->text('objectives');
            $table->text('activities');
            $table->text('resources')->nullable();
            $table->enum('status', ['draft', 'submitted', 'approved', 'revision_required'])->default('draft');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_notes')->nullable();
            $table->timestamps();

            $table->index(['teacher_id', 'term_id']);
        });

        Schema::create('schemes_of_work', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('staff')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('term_id')->constrained('terms')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->string('title', 180);
            $table->json('topics_json');
            $table->enum('status', ['draft', 'submitted', 'approved'])->default('draft');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('syllabus_coverage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheme_of_work_id')->constrained('schemes_of_work')->cascadeOnDelete();
            $table->string('topic_name', 180);
            $table->unsignedTinyInteger('planned_week');
            $table->date('completed_date')->nullable();
            $table->unsignedTinyInteger('coverage_percent')->default(0);
            $table->string('remarks', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('staff')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('term_id')->constrained('terms')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('stream_id')->nullable()->constrained('class_streams')->nullOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->string('title', 180);
            $table->text('instructions');
            $table->decimal('max_score', 6, 2)->default(20.00);
            $table->dateTime('due_date');
            $table->string('attachment_path', 255)->nullable();
            $table->enum('status', ['published', 'closed'])->default('published');
            $table->timestamps();

            $table->index(['class_id', 'subject_id', 'due_date']);
        });

        Schema::create('assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->text('submission_notes')->nullable();
            $table->string('attachment_path', 255)->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->decimal('score', 6, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['pending', 'submitted', 'graded', 'late'])->default('pending');
            $table->timestamps();

            $table->unique(['assignment_id', 'student_id']);
        });

        Schema::create('timetables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('term_id')->constrained('terms')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('stream_id')->nullable()->constrained('class_streams')->nullOnDelete();
            $table->string('title', 150);
            $table->enum('status', ['draft', 'active', 'archived'])->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['academic_year_id', 'term_id', 'class_id', 'stream_id'], 'uq_timetable_scope');
        });

        Schema::create('timetable_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('timetable_id')->constrained('timetables')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 1=Mon .. 5=Fri
            $table->foreignId('period_id')->constrained('periods')->restrictOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->foreignId('teacher_id')->constrained('staff')->restrictOnDelete();
            $table->foreignId('classroom_id')->nullable()->constrained('classrooms')->nullOnDelete();
            $table->boolean('is_double_period')->default(false);
            $table->timestamps();

            $table->unique(['timetable_id', 'day_of_week', 'period_id'], 'uq_tt_slot');
            $table->index(['teacher_id', 'day_of_week', 'period_id'], 'idx_tt_teacher_slot');
            $table->index(['classroom_id', 'day_of_week', 'period_id'], 'idx_tt_room_slot');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_entries');
        Schema::dropIfExists('timetables');
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('assignments');
        Schema::dropIfExists('syllabus_coverage');
        Schema::dropIfExists('schemes_of_work');
        Schema::dropIfExists('lesson_plans');
        Schema::dropIfExists('class_teacher_assignments');
        Schema::dropIfExists('teacher_subject_assignments');
        Schema::dropIfExists('class_subjects');
    }
};
