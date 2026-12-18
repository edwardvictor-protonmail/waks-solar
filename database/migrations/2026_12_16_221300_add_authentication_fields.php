<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('shareholder_profiles', 'transaction_pin_hash')) {
            Schema::table('shareholder_profiles', function (Blueprint $table) {
                $table->string('transaction_pin_hash')->nullable();
            });
        }

        if (! Schema::hasIndex('shareholder_profiles', 'shareholder_profiles_phone_number_unique', 'unique')) {
            Schema::table('shareholder_profiles', function (Blueprint $table) {
                $table->unique('phone_number');
            });
        }

        if (! Schema::hasTable('phone_otp_challenges')) {
            Schema::create('phone_otp_challenges', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shareholder_profile_id')->constrained()->restrictOnDelete();
                $table->string('phone_number', 32);
                $table->string('code_hash');
                $table->string('provider', 40);
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->unsignedTinyInteger('max_attempts')->default(5);
                $table->timestamp('expires_at')->index();
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('consumed_at')->nullable();
                $table->timestamps();
                $table->index(['shareholder_profile_id', 'consumed_at', 'expires_at'], 'phone_otp_profile_state_expiry_idx');
            });
        }

        if (! Schema::hasTable('identity_verification_status_histories')) {
            Schema::create('identity_verification_status_histories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('identity_verification_id');
                $table->unsignedBigInteger('changed_by')->nullable();
                $table->string('from_status', 32)->nullable();
                $table->string('to_status', 32);
                $table->text('notes')->nullable();
                $table->timestamp('changed_at')->useCurrent();
                $table->timestamps();
                $table->foreign('identity_verification_id', 'identity_verification_history_verification_fk')
                    ->references('id')->on('identity_verifications')->restrictOnDelete();
                $table->foreign('changed_by', 'identity_verification_history_changed_by_fk')
                    ->references('id')->on('users')->nullOnDelete();
                $table->index(['identity_verification_id', 'changed_at'], 'identity_verification_history_idx');
            });
        } else {
            if (! $this->hasForeignKey('identity_verification_status_histories', 'identity_verification_id', 'identity_verifications')) {
                Schema::table('identity_verification_status_histories', function (Blueprint $table) {
                    $table->foreign('identity_verification_id', 'identity_verification_history_verification_fk')
                        ->references('id')->on('identity_verifications')->restrictOnDelete();
                });
            }

            if (! $this->hasForeignKey('identity_verification_status_histories', 'changed_by', 'users')) {
                Schema::table('identity_verification_status_histories', function (Blueprint $table) {
                    $table->foreign('changed_by', 'identity_verification_history_changed_by_fk')
                        ->references('id')->on('users')->nullOnDelete();
                });
            }

            if (! Schema::hasIndex('identity_verification_status_histories', 'identity_verification_history_idx')) {
                Schema::table('identity_verification_status_histories', function (Blueprint $table) {
                    $table->index(['identity_verification_id', 'changed_at'], 'identity_verification_history_idx');
                });
            }
        }
    }

    private function hasForeignKey(string $tableName, string $columnName, string $referencedTable): bool
    {
        return collect(Schema::getForeignKeys($tableName))->contains(
            fn (array $foreignKey): bool => $foreignKey['columns'] === [$columnName]
                && $foreignKey['foreign_table'] === $referencedTable,
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('identity_verification_status_histories');
        Schema::dropIfExists('phone_otp_challenges');

        Schema::table('shareholder_profiles', function (Blueprint $table) {
            $table->dropUnique(['phone_number']);
            $table->dropColumn('transaction_pin_hash');
        });
    }
};
