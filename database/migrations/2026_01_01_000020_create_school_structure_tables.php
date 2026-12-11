<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name', 180);
            $table->string('short_name', 40)->nullable();
            $table->string('motto', 200)->nullable();
            $table->enum('curriculum_type', ['ghana_nacca', 'international', 'hybrid'])->default('ghana_nacca');
            $table->string('registration_code', 60)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('phone', 40)->nullable();
            $table->text('address')->nullable();
            $table->string('digital_gps_address', 40)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->string('currency_code', 10)->default('GHS');
            $table->string('currency_symbol', 10)->default('GH₵');
            $table->boolean('boarding_enabled')->default(true);
            $table->boolean('transport_enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('campuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('code', 30);
            $table->text('address')->nullable();
            $table->string('phone', 40)->nullable();
            $table->boolean('is_main')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'code']);
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('code', 20)->unique();
            $table->enum('type', ['academic', 'administrative', 'support'])->default('academic');
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('user_departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->boolean('is_head')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'department_id']);
        });

        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('name', 40)->unique();
            $table->string('code', 20)->unique();
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_current')->default(false);
            $table->enum('status', ['planned', 'active', 'closed'])->default('planned');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_current', 'status']);
        });

        Schema::create('terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->string('name', 50);
            $table->unsignedTinyInteger('term_number');
            $table->date('start_date');
            $table->date('end_date');
            $table->date('next_reopening_date')->nullable();
            $table->boolean('is_current')->default(false);
            $table->enum('status', ['planned', 'active', 'closed'])->default('planned');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['academic_year_id', 'term_number']);
            $table->index('is_current');
        });

        Schema::create('educational_levels', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('code', 20)->unique();
            $table->enum('category', ['kindergarten', 'primary', 'jhs', 'shs', 'custom'])->default('custom');
            $table->unsignedSmallInteger('sort_order')->default(1)->index();
            $table->enum('grading_mode', ['competency', 'numerical', 'bece', 'wassce', 'custom'])->default('numerical');
            $table->boolean('has_programmes')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('description', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('programmes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('educational_level_id')->constrained('educational_levels')->cascadeOnDelete();
            $table->string('name', 100)->unique();
            $table->string('code', 20)->unique();
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('educational_level_id')->constrained('educational_levels')->restrictOnDelete();
            $table->string('name', 80);
            $table->string('code', 20)->unique();
            $table->unsignedSmallInteger('sequence_order');
            $table->unsignedSmallInteger('capacity')->default(40);
            $table->boolean('is_terminal_class')->default(false);
            $table->foreignId('next_class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['educational_level_id', 'sequence_order']);
        });

        Schema::create('class_streams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('campus_id')->nullable()->constrained('campuses')->nullOnDelete();
            $table->foreignId('programme_id')->nullable()->constrained('programmes')->nullOnDelete();
            $table->string('name', 50);
            $table->string('code', 30)->unique();
            $table->unsignedSmallInteger('capacity')->default(40);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['class_id', 'name']);
        });

        Schema::create('classrooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campus_id')->nullable()->constrained('campuses')->nullOnDelete();
            $table->string('name', 80);
            $table->string('room_code', 30)->unique();
            $table->string('building', 80)->nullable();
            $table->unsignedSmallInteger('capacity')->default(40);
            $table->enum('room_type', ['classroom', 'lab', 'ict', 'library', 'hall', 'other'])->default('classroom');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('periods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->unsignedTinyInteger('period_number')->index();
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_break')->default(false);
            $table->foreignId('applicable_level_id')->nullable()->constrained('educational_levels')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('school_calendars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('term_id')->nullable()->constrained('terms')->nullOnDelete();
            $table->string('title', 150);
            $table->enum('event_type', ['holiday', 'exam', 'midterm', 'sports', 'pta', 'vacation', 'other']);
            $table->date('start_date');
            $table->date('end_date');
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['academic_year_id', 'start_date']);
        });

        Schema::create('subject_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('code', 20)->unique();
            $table->boolean('is_core')->default(true);
            $table->timestamps();
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('subject_category_id')->constrained('subject_categories')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('code', 20)->unique();
            $table->string('short_name', 30)->nullable();
            $table->boolean('is_elective')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('programme_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programme_id')->constrained('programmes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->boolean('is_core')->default(false);
            $table->string('combination_group', 60)->nullable();
            $table->timestamps();

            $table->unique(['programme_id', 'subject_id']);
        });

        Schema::create('promotion_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('educational_level_id')->constrained('educational_levels')->cascadeOnDelete();
            $table->string('name', 120);
            $table->decimal('min_average_score', 5, 2)->default(50.00);
            $table->decimal('min_attendance_percent', 5, 2)->default(75.00);
            $table->unsignedTinyInteger('max_failed_subjects')->default(2);
            $table->boolean('require_core_pass')->default(true);
            $table->boolean('auto_recommend')->default(true);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('graduation_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('educational_level_id')->constrained('educational_levels')->cascadeOnDelete();
            $table->foreignId('terminal_class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->string('name', 120);
            $table->decimal('min_overall_average', 5, 2)->default(50.00);
            $table->decimal('min_attendance_percent', 5, 2)->default(75.00);
            $table->boolean('require_fee_clearance')->default(true);
            $table->boolean('require_library_clearance')->default(true);
            $table->string('certificate_title', 150)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('graduation_requirements');
        Schema::dropIfExists('promotion_rules');
        Schema::dropIfExists('programme_subjects');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('subject_categories');
        Schema::dropIfExists('school_calendars');
        Schema::dropIfExists('periods');
        Schema::dropIfExists('classrooms');
        Schema::dropIfExists('class_streams');
        Schema::dropIfExists('classes');
        Schema::dropIfExists('programmes');
        Schema::dropIfExists('educational_levels');
        Schema::dropIfExists('terms');
        Schema::dropIfExists('academic_years');
        Schema::dropIfExists('user_departments');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('campuses');
        Schema::dropIfExists('schools');
    }
};
