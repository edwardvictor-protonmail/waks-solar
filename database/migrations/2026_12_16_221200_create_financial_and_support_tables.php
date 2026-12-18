<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_transaction_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->foreignId('reversal_of_id')->nullable()->constrained('financial_entries')->restrictOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('entry_type', 32)->index();
            $table->string('direction', 16);
            $table->unsignedBigInteger('amount_kobo');
            $table->char('currency', 3)->default('NGN');
            $table->string('reference', 100)->unique();
            $table->text('description');
            $table->string('status', 32)->default('pending')->index();
            $table->timestamp('effective_at')->nullable()->index();
            $table->timestamps();
            $table->index(['department_id', 'entry_type', 'effective_at'], 'financial_entries_department_type_date_idx');
        });

        Schema::create('department_income', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financial_entry_id')->unique()->constrained()->restrictOnDelete();
            $table->string('income_category', 80);
            $table->string('source_reference')->nullable();
            $table->timestamps();
        });

        Schema::create('department_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financial_entry_id')->unique()->constrained()->restrictOnDelete();
            $table->string('expense_category', 80);
            $table->string('payee_reference')->nullable();
            $table->timestamps();
        });

        Schema::create('operating_costs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financial_entry_id')->unique()->constrained()->restrictOnDelete();
            $table->string('cost_category', 80);
            $table->string('period', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('financial_report_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 180);
            $table->date('period_start');
            $table->date('period_end');
            $table->string('storage_disk', 40)->default('private');
            $table->string('storage_path');
            $table->string('status', 32)->default('draft')->index();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['department_id', 'period_start', 'period_end'], 'financial_reports_department_period_idx');
        });

        Schema::create('distribution_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->foreignId('financial_entry_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reference', 100)->unique();
            $table->string('status', 32)->default('pending')->index();
            $table->text('approval_basis')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('distributed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 180);
            $table->text('body');
            $table->string('status', 32)->default('draft')->index();
            $table->boolean('is_public')->default(false)->index();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['department_id', 'status', 'published_at']);
        });

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 60)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('subject', 180);
            $table->string('category', 60)->nullable();
            $table->string('status', 32)->default('open')->index();
            $table->string('priority', 20)->default('normal');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        Schema::create('support_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->longText('body');
            $table->boolean('is_internal')->default(false);
            $table->timestamps();
            $table->index(['support_ticket_id', 'created_at']);
        });

        Schema::create('support_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_message_id')->constrained()->restrictOnDelete();
            $table->string('storage_disk', 40)->default('private');
            $table->string('storage_path');
            $table->string('original_name')->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 100)->index();
            $table->morphs('auditable');
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('correlation_id', 80)->nullable()->index();
            $table->timestamp('occurred_at')->useCurrent()->index();
            $table->timestamps();
            $table->index(['actor_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('support_attachments');
        Schema::dropIfExists('support_messages');
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('distribution_records');
        Schema::dropIfExists('financial_report_publications');
        Schema::dropIfExists('operating_costs');
        Schema::dropIfExists('department_expenses');
        Schema::dropIfExists('department_income');
        Schema::dropIfExists('financial_entries');
    }
};
