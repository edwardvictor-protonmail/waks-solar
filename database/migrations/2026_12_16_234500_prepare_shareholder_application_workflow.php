<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('department_offerings', function (Blueprint $table) {
            $table->foreignId('allocation_rule_id')
                ->nullable()
                ->after('terms_version_id')
                ->constrained()
                ->restrictOnDelete();
        });

        Schema::table('shareholder_applications', function (Blueprint $table) {
            $table->string('applicant_name_snapshot', 150)->nullable()->after('shareholder_profile_id');
            $table->string('shareholder_number_snapshot', 40)->nullable()->after('applicant_name_snapshot');
            $table->foreignId('allocation_rule_id')->nullable()->after('department_offering_id')->constrained()->restrictOnDelete();
            $table->uuid('submission_key')->nullable();
            $table->unique('submission_key', 'shareholder_apps_submission_key_unique');
            $table->index(
                ['shareholder_profile_id', 'department_offering_id', 'status'],
                'app_profile_offering_status_idx',
            );
        });

        Schema::table('terms_acceptances', function (Blueprint $table) {
            $table->longText('content_snapshot')->nullable()->after('content_sha256_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('terms_acceptances', function (Blueprint $table) {
            $table->dropColumn('content_snapshot');
        });

        Schema::table('shareholder_applications', function (Blueprint $table) {
            $table->dropIndex('app_profile_offering_status_idx');
            $table->dropUnique('shareholder_apps_submission_key_unique');
            $table->dropConstrainedForeignId('allocation_rule_id');
            $table->dropColumn(['applicant_name_snapshot', 'shareholder_number_snapshot', 'submission_key']);
        });

        Schema::table('department_offerings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('allocation_rule_id');
        });
    }
};
