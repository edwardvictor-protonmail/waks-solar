<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('shareholder_applications')) {
            Schema::create('shareholder_applications', function (Blueprint $table) {
                $table->id();
                $table->string('reference', 60)->unique();
                $table->foreignId('shareholder_profile_id')->constrained()->restrictOnDelete();
                $table->foreignId('department_id')->constrained()->restrictOnDelete();
                $table->foreignId('shareholder_level_id')->constrained()->restrictOnDelete();
                $table->foreignId('department_offering_id')->nullable()->constrained()->restrictOnDelete();
                $table->foreignId('terms_version_id')->nullable()->constrained()->restrictOnDelete();
                $table->string('terms_version_snapshot', 40)->nullable();
                $table->string('terms_sha256_snapshot', 64)->nullable();
                $table->unsignedBigInteger('amount_kobo');
                $table->char('currency', 3)->default('NGN');
                $table->string('status', 32)->default('draft')->index();
                $table->timestamp('submitted_at')->nullable()->index();
                $table->timestamps();
                $table->index(['shareholder_profile_id', 'status']);
                $table->index(['department_id', 'status']);
            });
        }

        if (! Schema::hasTable('terms_acceptances')) {
            Schema::create('terms_acceptances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shareholder_application_id')->constrained()->restrictOnDelete();
                $table->foreignId('user_id')->constrained()->restrictOnDelete();
                $table->foreignId('terms_version_id')->constrained()->restrictOnDelete();
                $table->string('version_snapshot', 40);
                $table->string('content_sha256_snapshot', 64);
                $table->timestamp('accepted_at');
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();
                $table->unique(['shareholder_application_id', 'terms_version_id'], 'terms_acceptance_app_version_unique');
            });
        }

        if (! Schema::hasTable('application_status_histories')) {
            Schema::create('application_status_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shareholder_application_id')->constrained()->restrictOnDelete();
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('from_status', 32)->nullable();
                $table->string('to_status', 32);
                $table->text('note')->nullable();
                $table->timestamp('changed_at')->useCurrent();
                $table->timestamps();
                $table->index(['shareholder_application_id', 'changed_at'], 'application_status_app_changed_idx');
            });
        } elseif (! Schema::hasIndex('application_status_histories', 'application_status_app_changed_idx')) {
            Schema::table('application_status_histories', function (Blueprint $table) {
                $table->index(['shareholder_application_id', 'changed_at'], 'application_status_app_changed_idx');
            });
        }

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shareholder_application_id')->constrained()->restrictOnDelete();
            $table->string('reference', 80)->unique();
            $table->unsignedBigInteger('amount_kobo');
            $table->char('currency', 3)->default('NGN');
            $table->string('provider', 80);
            $table->string('provider_reference')->nullable()->unique();
            $table->string('status', 32)->default('pending')->index();
            $table->string('reconciliation_status', 32)->default('pending')->index();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->index(['shareholder_application_id', 'status']);
        });

        Schema::create('payment_provider_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_transaction_id')->constrained()->restrictOnDelete();
            $table->string('provider', 80);
            $table->string('event_reference', 160);
            $table->string('event_type', 100);
            $table->boolean('signature_verified')->default(false);
            $table->json('safe_metadata')->nullable();
            $table->timestamp('received_at')->useCurrent();
            $table->timestamps();
            $table->unique(['provider', 'event_reference'], 'payment_provider_event_unique');
            $table->index(['payment_transaction_id', 'received_at']);
        });

        Schema::create('payment_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_transaction_id')->constrained()->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 32)->index();
            $table->string('external_reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('reconciled_at')->nullable();
            $table->timestamps();
            $table->index(['payment_transaction_id', 'created_at'], 'payment_reconciliations_payment_created_idx');
        });

        Schema::create('ownership_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shareholder_application_id')->constrained()->restrictOnDelete();
            $table->foreignId('allocation_rule_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision', 32)->index();
            $table->decimal('ownership_units', 24, 8)->nullable();
            $table->decimal('ownership_percentage', 12, 8)->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('decided_at')->useCurrent();
            $table->timestamps();
            $table->index(['shareholder_application_id', 'decided_at']);
            $table->unique(['id', 'shareholder_application_id'], 'ownership_approvals_id_application_unique');
        });

        Schema::create('ownership_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shareholder_application_id')->unique();
            $table->unsignedBigInteger('ownership_approval_id')->unique();
            $table->foreign('shareholder_application_id')
                ->references('id')->on('shareholder_applications')->restrictOnDelete();
            $table->foreign(['ownership_approval_id', 'shareholder_application_id'], 'ownership_records_approval_app_foreign')
                ->references(['id', 'shareholder_application_id'])->on('ownership_approvals')->restrictOnDelete();
            $table->foreignId('shareholder_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->foreignId('shareholder_level_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('contribution_amount_kobo');
            $table->char('currency', 3)->default('NGN');
            $table->decimal('ownership_units', 24, 8)->nullable();
            $table->decimal('ownership_percentage', 12, 8)->nullable();
            $table->string('status', 32)->default('approved')->index();
            $table->timestamp('approved_at');
            $table->timestamps();
            $table->index(['shareholder_profile_id', 'department_id']);
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ownership_record_id')->unique()->constrained()->restrictOnDelete();
            $table->string('certificate_number', 80)->unique();
            $table->string('verification_token_hash', 64)->unique();
            $table->string('document_path')->nullable();
            $table->string('status', 32)->default('pending')->index();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('certificate_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('certificate_id')->constrained()->restrictOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->text('reason')->nullable();
            $table->timestamp('changed_at')->useCurrent();
            $table->timestamps();
            $table->index(['certificate_id', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_status_histories');
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('ownership_records');
        Schema::dropIfExists('ownership_approvals');
        Schema::dropIfExists('payment_reconciliations');
        Schema::dropIfExists('payment_provider_events');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('application_status_histories');
        Schema::dropIfExists('terms_acceptances');
        Schema::dropIfExists('shareholder_applications');
    }
};
