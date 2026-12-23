<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\Department;
use App\Models\SmtpSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrationAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_schema_has_all_final_columns_and_spatie_tables(): void
    {
        foreach (['departments', 'agreements', 'agreement_histories', 'email_notifications', 'smtp_settings', 'permissions', 'roles', 'model_has_roles', 'role_has_permissions'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table {$table}");
        }
        $this->assertFalse(Schema::hasTable('notification_recipients'));

        foreach (['parent_agreement_id', 'company_name', 'form_of_agreement', 'requested_date', 'review_sent_1', 'review_received_1', 'review_sent_2', 'review_received_2', 'approval_print_date', 'approval_signed_mjg_date', 'approval_sent_date', 'archived_lac_date', 'notif_h0_sent_at'] as $column) {
            $this->assertTrue(Schema::hasColumn('agreements', $column), "Missing agreements.{$column}");
        }
        foreach (['departemen_default', 'allowed_departments', 'role', 'status'] as $column) {
            $this->assertTrue(Schema::hasColumn('users', $column), "Missing users.{$column}");
        }
        $this->assertTrue(Schema::getColumnType('users', 'email') === 'varchar' || Schema::getColumnType('users', 'email') === 'string');
    }

    public function test_database_seeder_populates_reference_and_demo_without_destroying_other_users(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(10, Department::count());
        $this->assertNotNull(SmtpSetting::find(1));
        $this->assertSame(4, User::count());
        $this->assertSame(4, Agreement::count());
        $this->assertTrue(User::where('kode_singkatan', 'ITD')->firstOrFail()->hasRole('superadmin'));
        $this->assertTrue(User::where('kode_singkatan', 'FJR')->firstOrFail()->hasRole('admin'));

        $extra = User::create([
            'nama_lengkap' => 'Extra User',
            'kode_singkatan' => 'EXTRA',
            'email' => null,
            'password' => Hash::make('secret123'),
            'departemen_default' => 'MHO',
            'role' => 'user',
            'status' => 'approved',
        ]);
        $extra->assignRole('user');

        $this->seed(ReferenceDataSeeder::class);
        $this->seed(ReferenceDataSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertSame(10, Department::count());
        $this->assertSame(5, User::count());
        $this->assertSame(4, Agreement::count());
        $this->assertTrue(User::where('kode_singkatan', 'EXTRA')->exists());
    }

    public function test_baseline_migration_is_idempotent_and_adds_legacy_columns_without_losing_data(): void
    {
        $baseline = require database_path('migrations/2026_12_19_000002_create_medquest_tables.php');
        $baseline->up();
        $this->assertTrue(Schema::hasTable('agreements'));

        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('notification_recipients');
        Schema::dropIfExists('email_notifications');
        Schema::dropIfExists('agreement_histories');
        Schema::dropIfExists('agreements');
        Schema::enableForeignKeyConstraints();

        Schema::create('agreements', function ($table) {
            $table->id();
            $table->string('doc_type', 30)->default('COOPERATION');
            $table->string('department', 30);
            $table->text('document_number');
            $table->string('customer', 255);
            $table->text('product_description');
            $table->string('created_by_code', 20);
            $table->text('created_by_log');
            $table->timestamps();
        });
        DB::table('agreements')->insert([
            'doc_type' => 'COOPERATION',
            'department' => 'MHO',
            'document_number' => 'LEGACY-1',
            'customer' => 'Legacy Customer',
            'product_description' => 'Legacy Product',
            'created_by_code' => 'OLD',
            'created_by_log' => 'OLD, 01 JAN 2025',
        ]);

        $baseline->up();

        $row = DB::table('agreements')->where('document_number', 'LEGACY-1')->first();
        $this->assertNotNull($row);
        $this->assertSame('Legacy Customer', $row->customer);
        $this->assertTrue(Schema::hasColumn('agreements', 'company_name'));
        $this->assertTrue(Schema::hasColumn('agreements', 'parent_agreement_id'));
        $this->assertTrue(Schema::hasColumn('agreements', 'notif_h0_sent_at'));
        $this->assertTrue(Schema::hasTable('notification_recipients'));
        $this->assertTrue(Schema::hasTable('email_notifications'));
        $this->assertTrue(Schema::hasTable('agreement_histories'));
    }
}
