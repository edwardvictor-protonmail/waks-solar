<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('identity_verifications', function (Blueprint $table): void {
            if (! Schema::hasColumn('identity_verifications', 'face_verification_status')) {
                $table->string('face_verification_status', 32)
                    ->default('unavailable')
                    ->index();
            }

            if (! Schema::hasColumn('identity_verifications', 'face_verification_consent_at')) {
                $table->timestamp('face_verification_consent_at')->nullable();
            }

            if (! Schema::hasColumn('identity_verifications', 'face_verified_at')) {
                $table->timestamp('face_verified_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('identity_verifications', function (Blueprint $table): void {
            $table->dropIndex(['face_verification_status']);
            $table->dropColumn([
                'face_verification_status',
                'face_verification_consent_at',
                'face_verified_at',
            ]);
        });
    }
};
