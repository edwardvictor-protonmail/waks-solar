<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('payment_transactions', 'payment_method')) {
            Schema::table('payment_transactions', function (Blueprint $table): void {
                $table->string('payment_method', 32)->default('unknown')->after('provider');
            });
        }

        if (! Schema::hasTable('payment_transaction_status_histories')) {
            Schema::create('payment_transaction_status_histories', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('payment_transaction_id');
                $table->unsignedBigInteger('payment_provider_event_id')->nullable();
                $table->unsignedBigInteger('changed_by')->nullable();
                $table->string('from_status', 32)->nullable();
                $table->string('to_status', 32);
                $table->string('source', 24)->default('system');
                $table->text('note')->nullable();
                $table->timestamp('changed_at')->useCurrent();
                $table->timestamps();
                $table->index(['payment_transaction_id', 'changed_at'], 'payment_tx_status_tx_changed_idx');
                $table->index('payment_provider_event_id', 'pay_tx_status_event_idx');
                $table->index('changed_by', 'pay_tx_status_actor_idx');
            });
        }

        $foreignKeys = Schema::getForeignKeys('payment_transaction_status_histories');
        $foreignKeyColumns = [];

        foreach ($foreignKeys as $foreignKey) {
            $foreignKeyColumns = array_merge($foreignKeyColumns, $foreignKey['columns'] ?? []);
        }

        Schema::table('payment_transaction_status_histories', function (Blueprint $table) use ($foreignKeyColumns): void {
            if (! in_array('payment_transaction_id', $foreignKeyColumns, true)) {
                $table->foreign('payment_transaction_id', 'pay_tx_status_tx_fk')
                    ->references('id')
                    ->on('payment_transactions')
                    ->restrictOnDelete();
            }

            if (! in_array('payment_provider_event_id', $foreignKeyColumns, true)) {
                $table->foreign('payment_provider_event_id', 'pay_tx_status_event_fk')
                    ->references('id')
                    ->on('payment_provider_events')
                    ->restrictOnDelete();
            }

            if (! in_array('changed_by', $foreignKeyColumns, true)) {
                $table->foreign('changed_by', 'pay_tx_status_actor_fk')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transaction_status_histories');

        Schema::table('payment_transactions', function (Blueprint $table): void {
            $table->dropColumn('payment_method');
        });
    }
};
