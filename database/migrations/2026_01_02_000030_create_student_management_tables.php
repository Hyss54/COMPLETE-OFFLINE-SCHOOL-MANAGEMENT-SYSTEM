<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('houses', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('code', 20)->unique();
            $table->string('color_hex', 10)->default('#1e3a5f');
            $table->unsignedBigInteger('house_master_staff_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('student_id_number', 30)->unique();
            $table->string('admission_number', 30)->unique();
            $table->string('first_name', 80);
            $table->string('middle_name', 80)->nullable();
            $table->string('surname', 80);
            $table->enum('gender', ['male', 'female']);
            $table->date('date_of_birth');
            $table->string('nationality', 80)->default('Ghanaian');
            $table->string('religion', 60)->nullable();
            $table->text('residential_address');
            $table->string('gps_address', 40)->nullable();
            $table->string('previous_school', 150)->nullable();
            $table->date('admission_date');
            $table->foreignId('current_level_id')->constrained('educational_levels')->restrictOnDelete();
            $table->foreignId('current_class_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('current_stream_id')->nullable()->constrained('class_streams')->nullOnDelete();
            $table->foreignId('current_programme_id')->nullable()->constrained('programmes')->nullOnDelete();
            $table->foreignId('house_id')->nullable()->constrained('houses')->nullOnDelete();
            $table->enum('boarding_status', ['day', 'boarding'])->default('day');
            $table->string('photo_path', 255)->nullable();
            $table->char('qr_token', 36)->unique();
            $table->enum('status', ['active', 'graduated', 'transferred', 'withdrawn', 'suspended'])->default('active');
            $table->text('special_support_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['surname', 'first_name']);
            $table->index(['current_class_id', 'status']);
            $table->index(['current_level_id', 'status']);
        });

        Schema::create('guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('full_name', 150);
            $table->string('phone_primary', 30)->index();
            $table->string('phone_secondary', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('occupation', 100)->nullable();
            $table->text('residential_address')->nullable();
            $table->string('national_id', 60)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('full_name');
        });

        Schema::create('student_guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('guardian_id')->constrained('guardians')->cascadeOnDelete();
            $table->string('relationship', 50);
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_emergency_contact')->default(true);
            $table->boolean('is_authorized_pickup')->default(true);
            $table->boolean('receives_fee_notices')->default(true);
            $table->timestamps();

            $table->unique(['student_id', 'guardian_id']);
        });

        Schema::create('student_admissions', function (Blueprint $table) {
            $table->id();
            $table->string('application_no', 30)->unique();
            $table->string('first_name', 80);
            $table->string('middle_name', 80)->nullable();
            $table->string('surname', 80);
            $table->enum('gender', ['male', 'female']);
            $table->date('date_of_birth');
            $table->string('nationality', 80)->default('Ghanaian');
            $table->string('religion', 60)->nullable();
            $table->text('residential_address');
            $table->string('gps_address', 40)->nullable();
            $table->string('previous_school', 150)->nullable();
            $table->foreignId('preferred_level_id')->constrained('educational_levels')->restrictOnDelete();
            $table->foreignId('preferred_class_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('preferred_programme_id')->nullable()->constrained('programmes')->nullOnDelete();
            $table->enum('boarding_preference', ['day', 'boarding'])->default('day');
            $table->text('special_support_notes')->nullable();
            $table->json('guardian_payload');
            $table->decimal('entrance_score', 6, 2)->nullable();
            $table->text('entrance_notes')->nullable();
            $table->enum('status', ['submitted', 'under_review', 'assessed', 'approved', 'rejected', 'enrolled'])->default('submitted');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('enrolled_student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'preferred_level_id']);
        });

        Schema::create('student_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->nullable()->constrained('students')->cascadeOnDelete();
            $table->foreignId('admission_id')->nullable()->constrained('student_admissions')->cascadeOnDelete();
            $table->string('document_type', 80);
            $table->string('title', 150);
            $table->string('file_path', 255);
            $table->string('mime_type', 80);
            $table->unsignedBigInteger('file_size');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('student_id');
            $table->index('admission_id');
        });

        Schema::create('student_enrolments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('term_id')->constrained('terms')->restrictOnDelete();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('stream_id')->nullable()->constrained('class_streams')->nullOnDelete();
            $table->foreignId('programme_id')->nullable()->constrained('programmes')->nullOnDelete();
            $table->enum('status', ['enrolled', 'completed', 'repeated', 'withdrawn', 'transferred'])->default('enrolled');
            $table->date('enrolment_date');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'academic_year_id', 'term_id']);
            $table->index(['class_id', 'academic_year_id']);
        });

        Schema::create('student_class_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('stream_id')->nullable()->constrained('class_streams')->nullOnDelete();
            $table->foreignId('programme_id')->nullable()->constrained('programmes')->nullOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->enum('outcome', ['current', 'promoted', 'repeated', 'probation', 'graduated', 'transferred', 'withdrawn'])->default('current');
            $table->string('remarks', 255)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['student_id', 'academic_year_id']);
        });

        Schema::create('student_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->enum('transfer_type', ['internal_class', 'external_out', 'external_in']);
            $table->foreignId('from_class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->foreignId('to_class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->foreignId('to_stream_id')->nullable()->constrained('class_streams')->nullOnDelete();
            $table->string('external_school_name', 180)->nullable();
            $table->date('transfer_date');
            $table->text('reason');
            $table->enum('clearance_status', ['pending', 'cleared', 'rejected'])->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('student_id');
        });

        Schema::create('student_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->date('withdrawal_date');
            $table->text('reason');
            $table->boolean('academic_cleared')->default(false);
            $table->foreignId('academic_cleared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('finance_cleared')->default(false);
            $table->foreignId('finance_cleared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'status']);
        });

        Schema::create('student_awards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('term_id')->nullable()->constrained('terms')->nullOnDelete();
            $table->string('title', 150);
            $table->string('category', 60);
            $table->date('awarded_date');
            $table->text('description')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index('student_id');
        });

        Schema::create('student_emergency_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('contact_name', 120);
            $table->string('relationship', 50);
            $table->string('phone', 30);
            $table->string('alternate_phone', 30)->nullable();
            $table->unsignedTinyInteger('priority')->default(1);
            $table->timestamps();

            $table->index('student_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_emergency_contacts');
        Schema::dropIfExists('student_awards');
        Schema::dropIfExists('student_withdrawals');
        Schema::dropIfExists('student_transfers');
        Schema::dropIfExists('student_class_history');
        Schema::dropIfExists('student_enrolments');
        Schema::dropIfExists('student_documents');
        Schema::dropIfExists('student_admissions');
        Schema::dropIfExists('student_guardians');
        Schema::dropIfExists('guardians');
        Schema::dropIfExists('students');
        Schema::dropIfExists('houses');
    }
};
