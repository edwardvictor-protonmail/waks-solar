<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ownership_approvals', function (Blueprint $table): void {
            if (! Schema::hasColumn('ownership_approvals', 'allocation_rule_version_snapshot')) {
                $table->unsignedInteger('allocation_rule_version_snapshot')->nullable();
            }

            if (! Schema::hasColumn('ownership_approvals', 'allocation_rule_data_sha256_snapshot')) {
                $table->string('allocation_rule_data_sha256_snapshot', 64)->nullable();
            }

            if (! Schema::hasColumn('ownership_approvals', 'required_approvals_snapshot')) {
                $table->unsignedSmallInteger('required_approvals_snapshot')->nullable();
            }
        });

        Schema::table('certificates', function (Blueprint $table): void {
            if (! Schema::hasColumn('certificates', 'replacement_of_certificate_id')) {
                $table->unsignedBigInteger('replacement_of_certificate_id')->nullable();
            }

            if (! Schema::hasColumn('certificates', 'replacement_reason')) {
                $table->text('replacement_reason')->nullable();
            }

            if (! Schema::hasIndex('certificates', 'certificates_record_status_idx')) {
                $table->index(['ownership_record_id', 'status'], 'certificates_record_status_idx');
            }

            if (! Schema::hasIndex('certificates', 'certificates_replacement_of_idx')) {
                $table->index('replacement_of_certificate_id', 'certificates_replacement_of_idx');
            }
        });

        $foreignKeys = Schema::getForeignKeys('certificates');
        $replacementForeignKeyExists = collect($foreignKeys)->contains(
            fn (array $foreignKey): bool => in_array('replacement_of_certificate_id', $foreignKey['columns'] ?? [], true),
        );

        if (! $replacementForeignKeyExists) {
            Schema::table('certificates', function (Blueprint $table): void {
                $table->foreign('replacement_of_certificate_id', 'certificates_replacement_of_fk')
                    ->references('id')
                    ->on('certificates')
                    ->restrictOnDelete();
            });
        }

        if (Schema::hasIndex('certificates', 'certificates_ownership_record_id_unique')) {
            Schema::table('certificates', function (Blueprint $table): void {
                $table->dropUnique('certificates_ownership_record_id_unique');
            });
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Ownership and certificate decision history is retained and cannot be rolled back safely.');
    }
};
