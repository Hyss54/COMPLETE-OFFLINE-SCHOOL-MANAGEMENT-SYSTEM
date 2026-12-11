<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_positions', function (Blueprint $table) {
            $table->id();
            $table->string('title', 100);
            $table->string('code', 30)->unique();
            $table->enum('category', ['teaching', 'non_teaching', 'management']);
            $table->timestamps();
        });

        Schema::create('staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('staff_id_number', 30)->unique();
            $table->string('first_name', 80);
            $table->string('middle_name', 80)->nullable();
            $table->string('surname', 80);
            $table->enum('gender', ['male', 'female']);
            $table->date('date_of_birth')->nullable();
            $table->string('phone', 30);
            $table->string('email', 150)->nullable();
            $table->text('residential_address');
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('staff_position_id')->constrained('staff_positions')->restrictOnDelete();
            $table->enum('staff_category', ['teaching', 'non_teaching']);
            $table->date('employment_date');
            $table->enum('employment_status', ['active', 'on_leave', 'suspended', 'terminated', 'retired'])->default('active');
            $table->string('emergency_contact_name', 120)->nullable();
            $table->string('emergency_contact_phone', 30)->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['staff_category', 'employment_status']);
        });

        Schema::table('houses', function (Blueprint $table) {
            $table->foreign('house_master_staff_id')->references('id')->on('staff')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->dropForeign(['house_master_staff_id']);
        });
        Schema::dropIfExists('staff');
        Schema::dropIfExists('staff_positions');
    }
};
