<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('phone')->nullable()->index();
            $table->string('email')->nullable();
            $table->boolean('is_guest')->default(false);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('church_services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->boolean('requires_reference')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('inventory_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('funds', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type', 30);
            $table->boolean('is_restricted')->default(false);
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('pledge_campaigns', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('category')->nullable();
            $table->text('description')->nullable();
            $table->date('opened_on');
            $table->date('due_on')->nullable();
            $table->decimal('target_amount', 15, 2);
            $table->string('status', 20)->default('open');
            $table->foreignId('fund_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('offerings', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('type', 30);
            $table->date('service_date');
            $table->string('day_of_week', 20);
            $table->foreignId('church_service_id')->nullable()->constrained('church_services')->nullOnDelete();
            $table->string('sunday_school_class', 20)->nullable();
            $table->decimal('amount', 15, 2);
            $table->decimal('cash_amount', 15, 2)->default(0);
            $table->decimal('mobile_money_amount', 15, 2)->default(0);
            $table->text('description')->nullable();
            $table->foreignId('fund_id')->constrained()->restrictOnDelete();
            $table->foreignId('counted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->boolean('duplicate_confirmed')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['service_date', 'type']);
        });

        Schema::create('donations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('donor_name');
            $table->string('phone')->nullable();
            $table->date('received_on');
            $table->decimal('amount', 15, 2);
            $table->foreignId('payment_method_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('fund_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('member_pledges', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('pledge_campaign_id')->constrained()->restrictOnDelete();
            $table->foreignUlid('member_id')->constrained()->restrictOnDelete();
            $table->decimal('pledged_amount', 15, 2);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['pledge_campaign_id', 'member_id']);
        });

        Schema::create('pledge_payments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('member_pledge_id')->constrained()->restrictOnDelete();
            $table->date('paid_on');
            $table->decimal('amount', 15, 2);
            $table->foreignId('payment_method_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference')->nullable();
            $table->string('receipt_number')->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->date('expense_date');
            $table->string('description');
            $table->decimal('quantity', 12, 2)->nullable();
            $table->decimal('unit_cost', 15, 2)->nullable();
            $table->decimal('amount', 15, 2);
            $table->foreignId('fund_id')->constrained()->restrictOnDelete();
            $table->foreignId('expense_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('supplier')->nullable();
            $table->string('source_specification')->nullable();
            $table->string('voucher_path')->nullable();
            $table->string('status', 30)->default('pending_approval');
            $table->boolean('requires_override')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_comment')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('expense_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('expense_id')->constrained()->cascadeOnDelete();
            $table->foreignId('approver_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 20);
            $table->string('comment')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tithes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->date('received_on');
            $table->decimal('amount', 15, 2);
            $table->foreignUlid('member_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('fund_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tithe_expenses', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->date('expense_date');
            $table->string('description');
            $table->decimal('amount', 15, 2);
            $table->string('supplier')->nullable();
            $table->string('voucher_path')->nullable();
            $table->foreignId('fund_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('fund_transactions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('fund_id')->constrained()->restrictOnDelete();
            $table->string('direction', 10);
            $table->decimal('amount', 15, 2);
            $table->date('txn_date');
            $table->string('source_type');
            $table->string('source_id');
            $table->ulid('reverses_id')->nullable();
            $table->string('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->index(['source_type', 'source_id']);
            $table->index(['fund_id', 'txn_date']);
        });

        Schema::create('fund_transfers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('from_fund_id')->constrained('funds')->restrictOnDelete();
            $table->foreignId('to_fund_id')->constrained('funds')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->date('transferred_on');
            $table->string('reason');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('accounting_periods', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->string('status', 10)->default('open');
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->string('unlock_reason')->nullable();
            $table->foreignId('unlocked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['year', 'month']);
        });

        Schema::create('receipt_sequences', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->string('prefix');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['year', 'prefix']);
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('tag')->unique();
            $table->string('name');
            $table->foreignId('inventory_category_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->string('serial_number')->nullable();
            $table->date('purchased_on')->nullable();
            $table->decimal('purchase_cost', 15, 2)->nullable();
            $table->string('condition', 20)->default('good');
            $table->string('location')->nullable();
            $table->foreignUlid('custodian_id')->nullable()->constrained('members')->nullOnDelete();
            $table->string('photo_path')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('inventory_custody_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('from_member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->foreignUlid('to_member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->date('handed_over_on');
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('inventory_maintenance_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->string('issue');
            $table->date('reported_on');
            $table->string('status', 20)->default('open');
            $table->decimal('cost', 15, 2)->nullable();
            $table->foreignUlid('expense_id')->nullable()->constrained()->nullOnDelete();
            $table->text('resolution_notes')->nullable();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('inventory_stocktakes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->date('taken_on');
            $table->string('notes')->nullable();
            $table->foreignId('taken_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('inventory_stocktake_lines', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('inventory_stocktake_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->string('result', 20);
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_stocktake_lines');
        Schema::dropIfExists('inventory_stocktakes');
        Schema::dropIfExists('inventory_maintenance_logs');
        Schema::dropIfExists('inventory_custody_logs');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('receipt_sequences');
        Schema::dropIfExists('accounting_periods');
        Schema::dropIfExists('fund_transfers');
        Schema::dropIfExists('fund_transactions');
        Schema::dropIfExists('tithe_expenses');
        Schema::dropIfExists('tithes');
        Schema::dropIfExists('expense_approvals');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('pledge_payments');
        Schema::dropIfExists('member_pledges');
        Schema::dropIfExists('donations');
        Schema::dropIfExists('offerings');
        Schema::dropIfExists('pledge_campaigns');
        Schema::dropIfExists('funds');
        Schema::dropIfExists('inventory_categories');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('church_services');
        Schema::dropIfExists('members');
    }
};
