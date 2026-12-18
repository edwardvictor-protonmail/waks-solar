<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\DepartmentExpense;
use App\Models\DepartmentIncome;
use App\Models\FinancialEntry;
use App\Models\OwnershipApproval;
use App\Models\OwnershipRecord;
use App\Models\PaymentProviderEvent;
use App\Models\PaymentTransaction;
use App\Models\ShareholderApplication;
use App\Models\ShareholderLevel;
use App\Models\ShareholderProfile;
use App\Models\User;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\ShareholderLevelSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseArchitectureTest extends TestCase
{
    use DatabaseTransactions;

    public function test_domain_migrations_create_tables_with_foreign_keys(): void
    {
        foreach ([
            'shareholder_profiles',
            'departments',
            'shareholder_levels',
            'shareholder_applications',
            'payment_transactions',
            'payment_provider_events',
            'payment_transaction_status_histories',
            'ownership_approvals',
            'ownership_records',
            'certificates',
            'identity_verification_status_histories',
            'phone_otp_challenges',
            'financial_entries',
            'financial_report_publications',
            'distribution_records',
            'notifications',
            'support_tickets',
            'audit_logs',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table [{$table}] to exist.");
        }

        $foreignKeys = Schema::getForeignKeys('payment_transactions');

        $this->assertContains(
            'shareholder_applications',
            array_column($foreignKeys, 'foreign_table'),
        );

        $paymentHistoryForeignKeys = Schema::getForeignKeys('payment_transaction_status_histories');
        $this->assertContains('payment_transactions', array_column($paymentHistoryForeignKeys, 'foreign_table'));
        $this->assertContains('payment_provider_events', array_column($paymentHistoryForeignKeys, 'foreign_table'));

        $identityHistoryForeignKeys = Schema::getForeignKeys('identity_verification_status_histories');
        $this->assertContains(
            'identity_verifications',
            array_column($identityHistoryForeignKeys, 'foreign_table'),
        );

        $this->assertTrue(Schema::hasColumn('ownership_approvals', 'allocation_rule_version_snapshot'));
        $this->assertTrue(Schema::hasColumn('ownership_approvals', 'allocation_rule_data_sha256_snapshot'));
        $this->assertTrue(Schema::hasColumn('ownership_approvals', 'required_approvals_snapshot'));
        $certificateIndexes = Schema::getIndexes('certificates');
        $this->assertContains(
            ['ownership_record_id', 'status'],
            array_column($certificateIndexes, 'columns'),
        );
        $this->assertFalse(collect($certificateIndexes)->contains(
            fn (array $index): bool => $index['unique']
                && $index['columns'] === ['ownership_record_id'],
        ));
        $this->assertContains(
            'certificates',
            array_column(Schema::getForeignKeys('certificates'), 'foreign_table'),
        );
    }

    public function test_seeders_create_all_departments_and_exact_integer_kobo_levels_idempotently(): void
    {
        $this->seed([
            DepartmentSeeder::class,
            ShareholderLevelSeeder::class,
        ]);

        $this->assertSame(20, Department::count());
        $this->assertSame(3, ShareholderLevel::count());
        $this->assertSame([
            'Bakery Department',
            'Book and Publishing Department',
            'Construction and Property Development Department',
            'Farms Department',
            'Fishing Department',
            'Furniture Department',
            'Hospitals Department',
            'Hotels Department',
            'Livestock and Mammals Department',
            'Palm Oil Department',
            'Pottery Department',
            'Poultry and Chicken Farming Department',
            'Provision Stores Department',
            'Pure Water Department',
            'Rental Houses Department',
            'Rental Shops Department',
            'Rice Farming Department',
            'Solar Energy Business Department',
            'Vehicles Department',
            'Warehouses Department',
        ], Department::query()->orderBy('name')->pluck('name')->all());

        $hotels = Department::where('slug', 'hotels')->firstOrFail();
        $hotels->update(['status' => 'active', 'is_published' => true]);
        $small = ShareholderLevel::where('code', 'small')->firstOrFail();
        $small->update(['is_enabled' => true]);

        $this->seed([
            DepartmentSeeder::class,
            ShareholderLevelSeeder::class,
        ]);

        $this->assertSame('active', $hotels->fresh()->status);
        $this->assertTrue($small->fresh()->is_enabled);
        $this->assertSame(5_000_000, (int) $small->fresh()->amount_kobo);
        $this->assertSame(20_000_000, (int) ShareholderLevel::where('code', 'middle')->value('amount_kobo'));
        $this->assertSame(50_000_000, (int) ShareholderLevel::where('code', 'big')->value('amount_kobo'));
        $this->assertFalse((bool) ShareholderLevel::where('code', 'middle')->value('is_enabled'));
    }

    public function test_shareholder_application_and_payment_relationships_do_not_create_ownership(): void
    {
        $user = User::factory()->create();
        $profile = ShareholderProfile::create([
            'user_id' => $user->id,
            'shareholder_number' => 'WS-TEST-0001',
            'status' => 'pending',
        ]);
        $department = Department::create([
            'name' => 'Test Department',
            'slug' => 'test-department',
            'description' => 'A test-only department.',
        ]);
        $level = ShareholderLevel::create([
            'code' => 'test-level',
            'name' => 'Test Shareholder',
            'amount_kobo' => 5_000_000,
            'currency' => 'NGN',
        ]);
        $application = ShareholderApplication::create([
            'reference' => 'APP-TEST-0001',
            'shareholder_profile_id' => $profile->id,
            'department_id' => $department->id,
            'shareholder_level_id' => $level->id,
            'amount_kobo' => 5_000_000,
            'currency' => 'NGN',
            'status' => 'submitted',
        ]);
        $payment = PaymentTransaction::create([
            'shareholder_application_id' => $application->id,
            'reference' => 'PAY-TEST-0001',
            'amount_kobo' => 5_000_000,
            'currency' => 'NGN',
            'provider' => 'test-only',
            'status' => 'confirmed',
        ]);

        PaymentProviderEvent::create([
            'payment_transaction_id' => $payment->id,
            'provider' => 'test-only',
            'event_reference' => 'event-1',
            'event_type' => 'payment.confirmed',
            'signature_verified' => true,
        ]);

        $incomeEntry = FinancialEntry::create([
            'department_id' => $department->id,
            'entry_type' => 'income',
            'direction' => 'credit',
            'amount_kobo' => 5_000_000,
            'reference' => 'FIN-INCOME-TEST-0001',
            'description' => 'Test income entry.',
        ]);
        DepartmentIncome::create([
            'financial_entry_id' => $incomeEntry->id,
            'income_category' => 'investment',
        ]);

        $expenseEntry = FinancialEntry::create([
            'department_id' => $department->id,
            'entry_type' => 'expense',
            'direction' => 'debit',
            'amount_kobo' => 100_000,
            'reference' => 'FIN-EXPENSE-TEST-0001',
            'description' => 'Test expense entry.',
        ]);
        DepartmentExpense::create([
            'financial_entry_id' => $expenseEntry->id,
            'expense_category' => 'operating',
        ]);

        $this->assertSame($user->id, $profile->user->id);
        $this->assertSame($department->id, $application->department->id);
        $this->assertSame($level->id, $application->shareholderLevel->id);
        $this->assertSame($payment->id, $application->paymentTransactions->first()->id);
        $this->assertSame($payment->id, $payment->providerEvents->first()->paymentTransaction->id);
        $this->assertSame($payment->id, $department->payments()->firstOrFail()->id);
        $this->assertSame($incomeEntry->id, $department->incomes()->firstOrFail()->financialEntry->id);
        $this->assertSame($expenseEntry->id, $department->expenses()->firstOrFail()->financialEntry->id);
        $this->assertNull($application->fresh()->ownershipRecord);
        $this->assertSame(5_000_000, (int) $payment->amount_kobo);
    }

    public function test_ownership_record_must_reference_an_approval_for_the_same_application(): void
    {
        $user = User::factory()->create();
        $profile = ShareholderProfile::create([
            'user_id' => $user->id,
            'shareholder_number' => 'WS-TEST-APPROVAL-1',
        ]);
        $department = Department::create([
            'name' => 'Approval Department',
            'slug' => 'approval-department',
            'description' => 'Test.',
        ]);
        $level = ShareholderLevel::create([
            'code' => 'approval-level',
            'name' => 'Approval Level',
            'amount_kobo' => 5_000_000,
        ]);
        $application = ShareholderApplication::create([
            'reference' => 'APP-APPROVAL-0001',
            'shareholder_profile_id' => $profile->id,
            'department_id' => $department->id,
            'shareholder_level_id' => $level->id,
            'amount_kobo' => 5_000_000,
        ]);
        $approval = OwnershipApproval::create([
            'shareholder_application_id' => $application->id,
            'decision' => 'approved',
            'decided_at' => now(),
        ]);

        $record = OwnershipRecord::create([
            'shareholder_application_id' => $application->id,
            'ownership_approval_id' => $approval->id,
            'shareholder_profile_id' => $profile->id,
            'department_id' => $department->id,
            'shareholder_level_id' => $level->id,
            'contribution_amount_kobo' => 5_000_000,
            'approved_at' => now(),
        ]);

        $this->assertSame($record->id, $approval->fresh()->ownershipRecord->id);

        $secondApplication = ShareholderApplication::create([
            'reference' => 'APP-APPROVAL-0002',
            'shareholder_profile_id' => $profile->id,
            'department_id' => $department->id,
            'shareholder_level_id' => $level->id,
            'amount_kobo' => 5_000_000,
        ]);

        $this->expectException(QueryException::class);
        OwnershipRecord::create([
            'shareholder_application_id' => $secondApplication->id,
            'ownership_approval_id' => $approval->id,
            'shareholder_profile_id' => $profile->id,
            'department_id' => $department->id,
            'shareholder_level_id' => $level->id,
            'contribution_amount_kobo' => 5_000_000,
            'approved_at' => now(),
        ]);
    }

    public function test_department_slugs_are_unique(): void
    {
        $department = Department::create([
            'name' => 'Unique Department',
            'slug' => 'unique-department',
            'description' => 'Test.',
        ]);

        try {
            Department::create([
                'name' => 'Another Department',
                'slug' => $department->slug,
                'description' => 'Test.',
            ]);
            $this->fail('A duplicate department slug should be rejected.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }
    }

    public function test_verified_person_key_and_provider_event_reference_are_unique(): void
    {
        $firstUser = User::factory()->create();
        $profile = ShareholderProfile::create([
            'user_id' => $firstUser->id,
            'shareholder_number' => 'WS-TEST-KEY-1',
            'verified_person_key' => str_repeat('a', 64),
        ]);
        $secondUser = User::factory()->create();

        try {
            ShareholderProfile::create([
                'user_id' => $secondUser->id,
                'shareholder_number' => 'WS-TEST-KEY-2',
                'verified_person_key' => $profile->verified_person_key,
            ]);
            $this->fail('A verified person must not receive a second shareholder profile.');
        } catch (QueryException) {
            $this->assertDatabaseCount('shareholder_profiles', 1);
        }

        $department = Department::create([
            'name' => 'Event Department',
            'slug' => 'event-department',
            'description' => 'Test.',
        ]);
        $level = ShareholderLevel::create([
            'code' => 'event-level',
            'name' => 'Event Level',
            'amount_kobo' => 5_000_000,
        ]);
        $application = ShareholderApplication::create([
            'reference' => 'APP-EVENT-0001',
            'shareholder_profile_id' => $profile->id,
            'department_id' => $department->id,
            'shareholder_level_id' => $level->id,
            'amount_kobo' => 5_000_000,
        ]);
        $payment = PaymentTransaction::create([
            'shareholder_application_id' => $application->id,
            'reference' => 'PAY-EVENT-0001',
            'amount_kobo' => 5_000_000,
            'provider' => 'test-only',
        ]);
        $event = [
            'payment_transaction_id' => $payment->id,
            'provider' => 'test-only',
            'event_reference' => 'duplicate-event',
            'event_type' => 'payment.confirmed',
        ];
        PaymentProviderEvent::create($event);

        $this->expectException(QueryException::class);
        PaymentProviderEvent::create($event);
    }

    public function test_status_history_prevents_parent_deletion_and_remains_recorded(): void
    {
        $user = User::factory()->create();
        $profile = ShareholderProfile::create([
            'user_id' => $user->id,
            'shareholder_number' => 'WS-TEST-0002',
        ]);
        $department = Department::create([
            'name' => 'History Department',
            'slug' => 'history-department',
            'description' => 'Test.',
        ]);
        $level = ShareholderLevel::create([
            'code' => 'history-level',
            'name' => 'History Level',
            'amount_kobo' => 5_000_000,
        ]);
        $application = ShareholderApplication::create([
            'reference' => 'APP-TEST-0002',
            'shareholder_profile_id' => $profile->id,
            'department_id' => $department->id,
            'shareholder_level_id' => $level->id,
            'amount_kobo' => 5_000_000,
        ]);
        $application->statusHistory()->create([
            'from_status' => null,
            'to_status' => 'submitted',
            'changed_at' => now(),
        ]);

        try {
            $application->delete();
            $this->fail('An application with status history must not be deleted.');
        } catch (QueryException) {
            $this->assertDatabaseHas('application_status_histories', [
                'shareholder_application_id' => $application->id,
                'to_status' => 'submitted',
            ]);
        }
    }

    public function test_invalid_foreign_keys_are_rejected(): void
    {
        $this->expectException(QueryException::class);

        PaymentTransaction::create([
            'shareholder_application_id' => 999_999,
            'reference' => 'PAY-ORPHAN-0001',
            'amount_kobo' => 5_000_000,
            'currency' => 'NGN',
            'provider' => 'test-only',
        ]);
    }
}
