<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table): void {
            if (! Schema::hasColumn('announcements', 'scheduled_for')) {
                $table->timestamp('scheduled_for')->nullable()->index();
            }

            if (! Schema::hasColumn('announcements', 'notifications_sent_at')) {
                $table->timestamp('notifications_sent_at')->nullable();
            }

            if (! Schema::hasColumn('announcements', 'archived_at')) {
                $table->timestamp('archived_at')->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Communication history and scheduled publication metadata must be retained.');
    }
};
