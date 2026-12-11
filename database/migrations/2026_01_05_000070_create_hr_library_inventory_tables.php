<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // HR Management
        Schema::create('staff_departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->boolean('is_primary')->default(true);
            $table->timestamps();

            $table->unique(['staff_id', 'department_id']);
        });

        Schema::create('staff_qualifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->string('qualification_title', 150);
            $table->string('institution', 150);
            $table->year('year_obtained')->nullable();
            $table->string('specialization', 120)->nullable();
            $table->timestamps();

            $table->index('staff_id');
        });

        Schema::create('staff_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->string('document_type', 80);
            $table->string('title', 150);
            $table->string('file_path', 255);
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->unsignedSmallInteger('max_days_per_year')->default(21);
            $table->boolean('is_paid')->default(true);
            $table->timestamps();
        });

        Schema::create('leave_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedSmallInteger('days_requested');
            $table->text('reason');
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();

            $table->index(['staff_id', 'status']);
        });

        Schema::create('staff_appraisals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->date('appraisal_date');
            $table->decimal('rating_score', 4, 2);
            $table->text('strengths')->nullable();
            $table->text('areas_for_improvement')->nullable();
            $table->foreignId('appraised_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('payroll_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->unsignedTinyInteger('pay_month');
            $table->unsignedSmallInteger('pay_year');
            $table->decimal('basic_salary', 12, 2);
            $table->decimal('allowances', 12, 2)->default(0.00);
            $table->decimal('deductions', 12, 2)->default(0.00);
            $table->decimal('net_salary', 12, 2);
            $table->enum('status', ['draft', 'approved', 'paid'])->default('draft');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['staff_id', 'pay_month', 'pay_year'], 'uq_staff_payroll_period');
        });

        // Library Management
        Schema::create('library_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('code', 20)->unique();
            $table->timestamps();
        });

        Schema::create('library_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('library_category_id')->constrained('library_categories')->restrictOnDelete();
            $table->string('isbn', 30)->nullable()->index();
            $table->string('title', 200)->index();
            $table->string('author', 150);
            $table->string('publisher', 150)->nullable();
            $table->year('publication_year')->nullable();
            $table->unsignedInteger('total_copies')->default(1);
            $table->unsignedInteger('available_copies')->default(1);
            $table->string('shelf_location', 50)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('book_copies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('library_book_id')->constrained('library_books')->cascadeOnDelete();
            $table->string('accession_no', 40)->unique();
            $table->string('barcode', 50)->nullable();
            $table->enum('status', ['available', 'borrowed', 'damaged', 'lost'])->default('available');
            $table->timestamps();
        });

        Schema::create('book_borrowings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_copy_id')->constrained('book_copies')->restrictOnDelete();
            $table->enum('borrower_type', ['student', 'staff']);
            $table->unsignedBigInteger('borrower_id');
            $table->dateTime('borrowed_at');
            $table->date('due_date')->index();
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->enum('status', ['borrowed', 'returned', 'overdue', 'lost'])->default('borrowed');
            $table->timestamps();

            $table->index(['borrower_type', 'borrower_id', 'status'], 'idx_borrowing_entity');
        });

        Schema::create('book_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_borrowing_id')->unique()->constrained('book_borrowings')->cascadeOnDelete();
            $table->dateTime('returned_at');
            $table->enum('condition_on_return', ['good', 'damaged', 'lost'])->default('good');
            $table->foreignId('received_by')->constrained('users')->restrictOnDelete();
            $table->string('remarks', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('library_fines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_borrowing_id')->constrained('book_borrowings')->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->decimal('paid_amount', 10, 2)->default(0.00);
            $table->enum('status', ['unpaid', 'paid', 'waived'])->default('unpaid');
            $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Inventory & Procurement
        Schema::create('inventory_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('code', 20)->unique();
            $table->enum('item_type', ['consumable', 'fixed_asset']);
            $table->timestamps();
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_category_id')->constrained('inventory_categories')->restrictOnDelete();
            $table->string('item_code', 30)->unique();
            $table->string('name', 150);
            $table->string('unit', 30);
            $table->decimal('quantity_on_hand', 12, 2)->default(0);
            $table->decimal('reorder_level', 12, 2)->default(10);
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('inventory_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->enum('transaction_type', ['receipt', 'issue', 'adjustment']);
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->string('reference_no', 50)->nullable();
            $table->string('remarks', 255)->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['inventory_item_id', 'created_at']);
        });

        Schema::create('asset_register', function (Blueprint $table) {
            $table->id();
            $table->string('asset_tag', 40)->unique();
            $table->foreignId('inventory_category_id')->constrained('inventory_categories')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('serial_number', 100)->nullable();
            $table->date('purchase_date')->nullable();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->decimal('purchase_price', 12, 2)->default(0);
            $table->string('location', 120);
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->enum('condition', ['new', 'good', 'fair', 'poor', 'condemned'])->default('good');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('po_number', 40)->unique();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->date('order_date');
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->enum('status', ['draft', 'approved', 'received', 'cancelled'])->default('draft');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->restrictOnDelete();
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('line_total', 12, 2);
            $table->timestamps();
        });

        Schema::create('stock_issues', function (Blueprint $table) {
            $table->id();
            $table->string('issue_no', 40)->unique();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->restrictOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('issued_to_staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->decimal('quantity', 12, 2);
            $table->date('issue_date');
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->string('remarks', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_issues');
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('asset_register');
        Schema::dropIfExists('inventory_transactions');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('inventory_categories');
        Schema::dropIfExists('library_fines');
        Schema::dropIfExists('book_returns');
        Schema::dropIfExists('book_borrowings');
        Schema::dropIfExists('book_copies');
        Schema::dropIfExists('library_books');
        Schema::dropIfExists('library_categories');
        Schema::dropIfExists('payroll_records');
        Schema::dropIfExists('staff_appraisals');
        Schema::dropIfExists('leave_applications');
        Schema::dropIfExists('leave_types');
        Schema::dropIfExists('staff_documents');
        Schema::dropIfExists('staff_qualifications');
        Schema::dropIfExists('staff_departments');
    }
};
