<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title', 180);
            $table->text('body');
            $table->enum('audience_type', ['all', 'staff', 'teachers', 'parents', 'students', 'level', 'department']);
            $table->unsignedBigInteger('target_ref_id')->nullable();
            $table->enum('priority', ['normal', 'important', 'urgent'])->default('normal');
            $table->dateTime('published_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['audience_type', 'published_at']);
        });

        Schema::create('announcement_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained('announcements')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->unique(['announcement_id', 'user_id']);
        });

        Schema::create('internal_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->string('subject', 180);
            $table->text('body');
            $table->dateTime('sent_at');
            $table->timestamps();

            $table->index('sender_id');
        });

        Schema::create('message_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('internal_message_id')->constrained('internal_messages')->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->unique(['internal_message_id', 'recipient_id']);
        });

        Schema::create('school_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('term_id')->nullable()->constrained('terms')->nullOnDelete();
            $table->string('title', 180);
            $table->date('event_date')->index();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('venue', 120)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('backup_logs', function (Blueprint $table) {
            $table->id();
            $table->string('backup_name', 150);
            $table->enum('backup_type', ['manual', 'scheduled', 'pre_restore']);
            $table->enum('scope', ['database', 'documents', 'full']);
            $table->string('file_path', 255);
            $table->unsignedBigInteger('file_size_bytes')->default(0);
            $table->char('checksum_sha256', 64)->nullable();
            $table->enum('status', ['running', 'completed', 'failed', 'verified']);
            $table->text('error_message')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['status', 'created_at']);
        });

        Schema::create('restore_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('backup_log_id')->nullable()->constrained('backup_logs')->nullOnDelete();
            $table->string('source_path', 255);
            $table->string('pre_restore_backup_path', 255)->nullable();
            $table->enum('status', ['running', 'completed', 'failed']);
            $table->text('notes')->nullable();
            $table->foreignId('restored_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('file_attachments', function (Blueprint $table) {
            $table->id();
            $table->string('attachable_type', 120);
            $table->unsignedBigInteger('attachable_id');
            $table->string('disk', 40)->default('local');
            $table->string('file_path', 255);
            $table->string('original_name', 180);
            $table->string('mime_type', 80);
            $table->unsignedBigInteger('size_bytes');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['attachable_type', 'attachable_id']);
        });

        Schema::create('system_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->enum('level', ['info', 'warning', 'critical'])->default('info');
            $table->string('event', 100);
            $table->json('context')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['level', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_activity_logs');
        Schema::dropIfExists('file_attachments');
        Schema::dropIfExists('restore_logs');
        Schema::dropIfExists('backup_logs');
        Schema::dropIfExists('school_events');
        Schema::dropIfExists('message_recipients');
        Schema::dropIfExists('internal_messages');
        Schema::dropIfExists('announcement_recipients');
        Schema::dropIfExists('announcements');
    }
};
