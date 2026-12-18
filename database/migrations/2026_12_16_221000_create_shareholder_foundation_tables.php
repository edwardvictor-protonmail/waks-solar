<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->text('description');
            $table->string('status', 32)->default('draft')->index();
            $table->unsignedBigInteger('funding_target_kobo')->nullable();
            $table->json('settings')->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('shareholder_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('shareholder_number', 40)->unique();
            $table->string('verified_person_key', 64)->nullable()->unique();
            $table->string('phone_number', 32)->nullable()->index();
            $table->text('residential_address')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('status', 32)->default('pending')->index();
            $table->timestamp('phone_verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('identity_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shareholder_profile_id')->constrained()->restrictOnDelete();
            $table->string('provider', 80)->nullable();
            $table->string('provider_reference')->nullable()->index();
            $table->string('verification_type', 40);
            $table->string('status', 32)->default('pending')->index();
            $table->timestamp('consent_recorded_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_notes')->nullable();
            $table->timestamps();
            $table->index(['shareholder_profile_id', 'verification_type', 'status'], 'identity_verifications_profile_type_status_idx');
        });

        Schema::create('identity_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('identity_verification_id')->constrained()->restrictOnDelete();
            $table->string('document_type', 50);
            $table->string('storage_disk', 40)->default('private');
            $table->string('storage_path');
            $table->string('original_name')->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->string('checksum_sha256', 64)->nullable();
            $table->timestamp('retention_until')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
            $table->index(['identity_verification_id', 'document_type'], 'identity_documents_verification_type_idx');
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('scope', 32)->default('company');
            $table->string('description')->nullable();
            $table->timestamps();
            $table->unique(['name', 'scope']);
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('role_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamps();
            $table->unique(['role_id', 'user_id']);
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permission_id')->constrained()->restrictOnDelete();
            $table->foreignId('role_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['permission_id', 'role_id']);
        });

        Schema::create('department_manager_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('role_id')->constrained()->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('starts_at')->useCurrent();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
            $table->unique(['department_id', 'user_id', 'role_id'], 'department_manager_assignments_unique');
            $table->index(['user_id', 'ends_at']);
        });

        Schema::create('shareholder_levels', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 100)->unique();
            $table->unsignedBigInteger('amount_kobo');
            $table->char('currency', 3)->default('NGN');
            $table->boolean('is_enabled')->default(false);
            $table->timestamps();
            $table->index(['is_enabled', 'amount_kobo']);
        });

        Schema::create('terms_versions', function (Blueprint $table) {
            $table->id();
            $table->string('terms_type', 40);
            $table->string('version', 40);
            $table->longText('content');
            $table->string('content_sha256', 64);
            $table->string('status', 32)->default('draft')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('effective_at')->nullable();
            $table->timestamps();
            $table->unique(['terms_type', 'version']);
        });

        Schema::create('department_offerings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->foreignId('shareholder_level_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('amount_kobo');
            $table->char('currency', 3)->default('NGN');
            $table->foreignId('terms_version_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('status', 32)->default('draft')->index();
            $table->boolean('is_public')->default(false)->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
            $table->unique(['department_id', 'shareholder_level_id', 'version'], 'department_offerings_version_unique');
            $table->index(['department_id', 'status', 'is_public']);
        });

        Schema::create('allocation_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->json('rule_data')->nullable();
            $table->string('status', 32)->default('draft')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('effective_at')->nullable();
            $table->timestamps();
            $table->unique(['department_id', 'version']);
        });

        Schema::create('allocation_rule_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('allocation_rule_id')->constrained()->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision', 32);
            $table->text('reason')->nullable();
            $table->timestamp('decided_at')->useCurrent();
            $table->timestamps();
            $table->index(['allocation_rule_id', 'decided_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allocation_rule_approvals');
        Schema::dropIfExists('allocation_rules');
        Schema::dropIfExists('department_offerings');
        Schema::dropIfExists('terms_versions');
        Schema::dropIfExists('shareholder_levels');
        Schema::dropIfExists('department_manager_assignments');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('identity_documents');
        Schema::dropIfExists('identity_verifications');
        Schema::dropIfExists('shareholder_profiles');
        Schema::dropIfExists('departments');
    }
};
