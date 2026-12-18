<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasIndex('department_manager_assignments', 'department_manager_assignments_lookup_idx')) {
            Schema::table('department_manager_assignments', function (Blueprint $table): void {
                $table->index(
                    ['department_id', 'user_id', 'starts_at', 'ends_at'],
                    'department_manager_assignments_lookup_idx',
                );
            });
        }

        if (Schema::hasIndex('department_manager_assignments', 'department_manager_assignments_unique')) {
            Schema::table('department_manager_assignments', function (Blueprint $table): void {
                $table->dropUnique('department_manager_assignments_unique');
            });
        }

        if (! Schema::hasTable('financial_entry_status_histories')) {
            Schema::create('financial_entry_status_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('financial_entry_id')->constrained()->restrictOnDelete();
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('from_status', 32)->nullable();
                $table->string('to_status', 32);
                $table->text('reason')->nullable();
                $table->timestamp('changed_at')->useCurrent();
                $table->timestamps();
                $table->index(['financial_entry_id', 'changed_at'], 'financial_entry_status_entry_changed_idx');
            });
        }

        if (! Schema::hasTable('distribution_policies')) {
            Schema::create('distribution_policies', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('department_id')->constrained()->restrictOnDelete();
                $table->unsignedInteger('version');
                $table->string('title', 180);
                $table->longText('policy_text');
                $table->string('status', 32)->default('draft')->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('effective_at')->nullable()->index();
                $table->timestamps();
                $table->unique(['department_id', 'version'], 'distribution_policies_department_version_unique');
            });
        }

        if (! Schema::hasTable('distribution_policy_approvals')) {
            Schema::create('distribution_policy_approvals', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('distribution_policy_id')->constrained()->restrictOnDelete();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('decision', 32)->index();
                $table->text('reason');
                $table->timestamp('decided_at')->useCurrent();
                $table->timestamps();
                $table->index(['distribution_policy_id', 'decided_at'], 'distribution_policy_approvals_policy_date_idx');
            });
        }

        if (! Schema::hasColumn('distribution_records', 'distribution_policy_id')) {
            Schema::table('distribution_records', function (Blueprint $table): void {
                $table->foreignId('distribution_policy_id')
                    ->nullable()
                    ->after('department_id')
                    ->constrained()
                    ->restrictOnDelete();
            });
        }

        if (! Schema::hasTable('distribution_status_histories')) {
            Schema::create('distribution_status_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('distribution_record_id')->constrained()->restrictOnDelete();
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('from_status', 32)->nullable();
                $table->string('to_status', 32);
                $table->text('reason')->nullable();
                $table->timestamp('changed_at')->useCurrent();
                $table->timestamps();
                $table->index(['distribution_record_id', 'changed_at'], 'distribution_status_record_changed_idx');
            });
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Department financial and distribution approval history is retained and cannot be rolled back safely.');
    }
};
