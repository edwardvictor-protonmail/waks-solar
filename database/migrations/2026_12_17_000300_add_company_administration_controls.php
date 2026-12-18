<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table): void {
            if (! Schema::hasColumn('departments', 'image_path')) {
                $table->string('image_path')->nullable();
            }

            if (! Schema::hasColumn('departments', 'archived_at')) {
                $table->timestamp('archived_at')->nullable()->index();
            }
        });

        Schema::table('support_tickets', function (Blueprint $table): void {
            if (! Schema::hasColumn('support_tickets', 'assigned_to')) {
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            }
        });

        if (! Schema::hasTable('shareholder_account_status_histories')) {
            Schema::create('shareholder_account_status_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('shareholder_profile_id')
                    ->constrained('shareholder_profiles', null, 'sah_profile_fk')
                    ->restrictOnDelete();
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('from_status', 32);
                $table->string('to_status', 32);
                $table->text('reason');
                $table->timestamp('changed_at')->useCurrent();
                $table->timestamps();
                $table->index(['shareholder_profile_id', 'changed_at'], 'shareholder_account_history_profile_date_idx');
            });
        }

        if (! Schema::hasTable('shareholder_level_change_histories')) {
            Schema::create('shareholder_level_change_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('shareholder_level_id')
                    ->constrained('shareholder_levels', null, 'shl_history_level_fk')
                    ->restrictOnDelete();
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedBigInteger('from_amount_kobo');
                $table->unsignedBigInteger('to_amount_kobo');
                $table->boolean('from_enabled');
                $table->boolean('to_enabled');
                $table->text('reason');
                $table->timestamp('changed_at')->useCurrent();
                $table->timestamps();
                $table->index(['shareholder_level_id', 'changed_at'], 'shareholder_level_history_level_date_idx');
            });
        }

        if (! Schema::hasTable('department_offering_status_histories')) {
            Schema::create('department_offering_status_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('department_offering_id')
                    ->constrained('department_offerings', null, 'doh_offering_fk')
                    ->restrictOnDelete();
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('from_status', 32);
                $table->string('to_status', 32);
                $table->boolean('from_public');
                $table->boolean('to_public');
                $table->text('reason');
                $table->timestamp('changed_at')->useCurrent();
                $table->timestamps();
                $table->index(['department_offering_id', 'changed_at'], 'department_offer_history_offer_date_idx');
            });
        }

        if (! Schema::hasTable('support_ticket_status_histories')) {
            Schema::create('support_ticket_status_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('support_ticket_id')
                    ->constrained('support_tickets', null, 'stsh_ticket_fk')
                    ->restrictOnDelete();
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->string('from_status', 32)->nullable();
                $table->string('to_status', 32);
                $table->text('reason');
                $table->timestamp('changed_at')->useCurrent();
                $table->timestamps();
                $table->index(['support_ticket_id', 'changed_at'], 'support_ticket_history_ticket_date_idx');
            });
        }

        if (! Schema::hasTable('financial_report_status_histories')) {
            Schema::create('financial_report_status_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('financial_report_publication_id')
                    ->constrained('financial_report_publications', null, 'frsh_report_fk')
                    ->restrictOnDelete();
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('from_status', 32);
                $table->string('to_status', 32);
                $table->text('reason');
                $table->timestamp('changed_at')->useCurrent();
                $table->timestamps();
                $table->index(['financial_report_publication_id', 'changed_at'], 'financial_report_history_report_date_idx');
            });
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Company administration history and department archive metadata must be retained.');
    }
};
