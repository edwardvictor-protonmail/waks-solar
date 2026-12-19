<?php

namespace Tests\Feature;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SessionTableRepairMigrationTest extends TestCase
{
    use DatabaseTransactions;

    private string $originalDefaultConnection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalDefaultConnection = config('database.default');
        config([
            'database.connections.session_migration_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);

        DB::purge('session_migration_test');
        DB::setDefaultConnection('session_migration_test');
    }

    protected function tearDown(): void
    {
        DB::setDefaultConnection($this->originalDefaultConnection);
        DB::purge('session_migration_test');

        parent::tearDown();
    }

    public function test_it_creates_the_laravel_database_session_schema_when_missing(): void
    {
        $this->sessionMigration()->up();

        $schema = Schema::connection('session_migration_test');
        $this->assertSame(
            ['id', 'user_id', 'ip_address', 'user_agent', 'payload', 'last_activity'],
            $schema->getColumnListing('sessions'),
        );

        $indexes = $schema->getIndexes('sessions');
        $this->assertTrue(collect($indexes)->contains(
            fn (array $index): bool => $index['columns'] === ['user_id'],
        ));
        $this->assertTrue(collect($indexes)->contains(
            fn (array $index): bool => $index['columns'] === ['last_activity'],
        ));
    }

    public function test_it_preserves_existing_session_data_and_does_not_drop_the_table_on_rollback(): void
    {
        Schema::connection('session_migration_test')->create('sessions', function ($table): void {
            $table->string('id')->primary();
            $table->longText('payload');
        });
        DB::connection('session_migration_test')->table('sessions')->insert([
            'id' => 'existing-session',
            'payload' => 'existing-payload',
        ]);

        $migration = $this->sessionMigration();
        $migration->up();
        $migration->down();

        $this->assertSame(
            'existing-payload',
            DB::connection('session_migration_test')
                ->table('sessions')
                ->where('id', 'existing-session')
                ->value('payload'),
        );
    }

    private function sessionMigration(): Migration
    {
        return require database_path('migrations/2026_12_19_000000_ensure_sessions_table_exists.php');
    }
}
