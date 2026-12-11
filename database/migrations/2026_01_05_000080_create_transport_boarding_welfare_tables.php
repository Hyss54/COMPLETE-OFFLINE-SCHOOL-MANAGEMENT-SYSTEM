<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Transport Management
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('registration_no', 30)->unique();
            $table->string('vehicle_name', 100);
            $table->unsignedSmallInteger('capacity');
            $table->enum('status', ['active', 'maintenance', 'retired'])->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->string('full_name', 120);
            $table->string('license_no', 50)->unique();
            $table->date('license_expiry');
            $table->string('phone', 30);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('transport_routes', function (Blueprint $table) {
            $table->id();
            $table->string('route_name', 120);
            $table->string('route_code', 20)->unique();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            $table->decimal('term_fee', 10, 2)->default(0.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('route_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transport_route_id')->constrained('transport_routes')->cascadeOnDelete();
            $table->string('stop_name', 120);
            $table->time('pickup_time')->nullable();
            $table->unsignedTinyInteger('stop_order')->default(1);
            $table->timestamps();
        });

        Schema::create('student_transport_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('term_id')->constrained('terms')->restrictOnDelete();
            $table->foreignId('transport_route_id')->constrained('transport_routes')->restrictOnDelete();
            $table->foreignId('route_stop_id')->nullable()->constrained('route_stops')->nullOnDelete();
            $table->enum('status', ['active', 'cancelled'])->default('active');
            $table->timestamps();

            $table->unique(['student_id', 'academic_year_id', 'term_id'], 'uq_student_transport_term');
        });

        Schema::create('vehicle_maintenance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->date('maintenance_date');
            $table->text('description');
            $table->decimal('cost', 10, 2);
            $table->string('vendor', 120)->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('fuel_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->date('fuel_date');
            $table->decimal('liters', 8, 2);
            $table->decimal('cost', 10, 2);
            $table->unsignedInteger('odometer_km')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        // Boarding Management
        Schema::create('dormitories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('house_id')->nullable()->constrained('houses')->nullOnDelete();
            $table->string('name', 100)->unique();
            $table->enum('gender', ['male', 'female', 'mixed']);
            $table->foreignId('supervisor_staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->unsignedSmallInteger('capacity');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('dormitory_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dormitory_id')->constrained('dormitories')->cascadeOnDelete();
            $table->string('room_number', 30);
            $table->unsignedSmallInteger('capacity');
            $table->timestamps();

            $table->unique(['dormitory_id', 'room_number']);
        });

        Schema::create('dormitory_beds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dormitory_room_id')->constrained('dormitory_rooms')->cascadeOnDelete();
            $table->string('bed_code', 30);
            $table->enum('status', ['available', 'occupied', 'maintenance'])->default('available');
            $table->timestamps();

            $table->unique(['dormitory_room_id', 'bed_code']);
        });

        Schema::create('boarding_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('term_id')->constrained('terms')->restrictOnDelete();
            $table->foreignId('dormitory_bed_id')->constrained('dormitory_beds')->restrictOnDelete();
            $table->foreignId('allocated_by')->constrained('users')->restrictOnDelete();
            $table->enum('status', ['active', 'checked_out'])->default('active');
            $table->timestamps();

            $table->unique(['student_id', 'academic_year_id', 'term_id'], 'uq_boarding_student_term');
        });

        Schema::create('boarding_roll_calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dormitory_id')->constrained('dormitories')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->date('roll_date');
            $table->enum('session_type', ['morning', 'evening']);
            $table->enum('status', ['present', 'absent', 'exeat', 'sickbay']);
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'roll_date', 'session_type'], 'uq_boarding_roll');
        });

        // Student Welfare: Medical & Discipline
        Schema::create('student_medical_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->enum('record_type', ['baseline_profile', 'clinic_visit', 'incident', 'medication', 'referral']);
            $table->string('blood_group', 10)->nullable();
            $table->text('allergies')->nullable();
            $table->text('chronic_conditions')->nullable();
            $table->dateTime('visit_date');
            $table->text('symptoms')->nullable();
            $table->text('diagnosis_notes')->nullable();
            $table->text('medication_given')->nullable();
            $table->string('referred_to', 150)->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['student_id', 'visit_date']);
        });

        Schema::create('student_disciplinary_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('term_id')->nullable()->constrained('terms')->nullOnDelete();
            $table->date('incident_date');
            $table->enum('severity', ['minor', 'moderate', 'major', 'critical']);
            $table->string('category', 80);
            $table->text('description');
            $table->text('investigation_notes')->nullable();
            $table->string('sanction', 180)->nullable();
            $table->text('corrective_action')->nullable();
            $table->boolean('parent_notified')->default(false);
            $table->boolean('counseling_referred')->default(false);
            $table->foreignId('reported_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['open', 'investigating', 'resolved', 'closed'])->default('open');
            $table->timestamps();

            $table->index(['student_id', 'incident_date']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_disciplinary_records');
        Schema::dropIfExists('student_medical_records');
        Schema::dropIfExists('boarding_roll_calls');
        Schema::dropIfExists('boarding_allocations');
        Schema::dropIfExists('dormitory_beds');
        Schema::dropIfExists('dormitory_rooms');
        Schema::dropIfExists('dormitories');
        Schema::dropIfExists('fuel_records');
        Schema::dropIfExists('vehicle_maintenance');
        Schema::dropIfExists('student_transport_assignments');
        Schema::dropIfExists('route_stops');
        Schema::dropIfExists('transport_routes');
        Schema::dropIfExists('drivers');
        Schema::dropIfExists('vehicles');
    }
};
