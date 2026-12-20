<?php

namespace Tests\Feature;

use App\Livewire\Documents\Detail as DocumentDetail;
use App\Livewire\Settings\Users\Edit as UsersEdit;
use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\Company;
use App\Models\Department;
use App\Models\EmailNotification;
use App\Models\NotificationRecipient;
use App\Models\SmtpSetting;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class UuidRouteKeyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_uuid_columns_follow_id_on_app_tables(): void
    {
        foreach ([
            'users',
            'companies',
            'departments',
            'agreements',
            'agreement_histories',
            'email_notifications',
            'notification_recipients',
            'smtp_settings',
        ] as $table) {
            $this->assertTrue(Schema::hasColumn($table, 'uuid'), "{$table} is missing uuid");
        }
    }

    public function test_models_generate_uuid_and_use_it_as_route_key(): void
    {
        $user = User::create([
            'nama_lengkap' => 'UUID Admin',
            'kode_singkatan' => 'UUA1',
            'email' => 'uuid-admin@example.test',
            'password' => 'secret123',
            'departemen_default' => 'ALL',
            'allowed_departments' => 'ALL',
            'role' => 'superadmin',
            'status' => 'approved',
        ]);
        $user->assignRole('superadmin');

        $company = Company::create([
            'kode_company' => 'UUC',
            'nama_company' => 'UUID Company',
            'created_at' => now(),
        ]);
        $department = Department::create([
            'company_id' => $company->id,
            'kode_dept' => 'UUD',
            'nama_dept' => 'UUID Department',
            'created_at' => now(),
        ]);
        $agreement = Agreement::create([
            'doc_type' => 'COOPERATION',
            'status_proses' => 'PENGAJUAN',
            'department' => $department->kode_dept,
            'document_number' => 'UUID-DOC-1',
            'customer' => 'Customer',
            'product_description' => 'Product',
            'serial_number' => 'N/A',
            'effective_date_na' => true,
            'expiry_date_na' => true,
            'created_by_user_id' => $user->id,
            'created_by_code' => 'UUA1',
            'created_by_log' => 'UUA1, 01 JAN 2026',
        ]);

        foreach ([$user, $company, $department, $agreement] as $model) {
            $this->assertTrue(Str::isUuid($model->uuid));
            $this->assertSame('uuid', $model->getRouteKeyName());
        }

        foreach ([
            AgreementHistory::class,
            EmailNotification::class,
            NotificationRecipient::class,
            SmtpSetting::class,
        ] as $class) {
            $this->assertSame('uuid', (new $class)->getRouteKeyName());
        }

        $this->assertStringEndsWith('/settings/users/'.$user->uuid, route('settings.users.show', $user));
        $this->assertStringEndsWith('/companies/'.$company->uuid, route('companies.show', $company));
        $this->assertStringEndsWith('/departments/'.$department->uuid.'/edit', route('departments.edit', $department));
        $this->assertStringEndsWith('/documents/'.$agreement->uuid, route('documents.show', $agreement));
    }

    public function test_uuid_route_parameters_resolve_models(): void
    {
        $user = User::create([
            'nama_lengkap' => 'UUID Admin',
            'kode_singkatan' => 'UUA2',
            'email' => 'uuid-route@example.test',
            'password' => 'secret123',
            'departemen_default' => 'ALL',
            'allowed_departments' => 'ALL',
            'role' => 'superadmin',
            'status' => 'approved',
        ]);
        $user->assignRole('superadmin');

        $agreement = Agreement::create([
            'doc_type' => 'COOPERATION',
            'status_proses' => 'PENGAJUAN',
            'department' => 'MHO',
            'document_number' => 'UUID-DOC-2',
            'customer' => 'Customer',
            'product_description' => 'Product',
            'serial_number' => 'N/A',
            'effective_date_na' => true,
            'expiry_date_na' => true,
            'created_by_user_id' => $user->id,
            'created_by_code' => 'UUA2',
            'created_by_log' => 'UUA2, 01 JAN 2026',
        ]);

        $this->actingAs($user)->get('/documents/'.$agreement->uuid)
            ->assertOk()
            ->assertSeeLivewire(DocumentDetail::class);
        $detail = Livewire::actingAs($user)->test(DocumentDetail::class, ['document' => $agreement->uuid]);
        $this->assertSame($agreement->uuid, $detail->viewData('uuid'));
        $this->assertSame($agreement->id, $detail->viewData('id'));

        $this->actingAs($user)->get('/documents/not-a-valid-uuid')
            ->assertRedirect(route('documents.index'));
        $this->assertSame('Document record not found.', session('toasts.0.description'));

        $this->actingAs($user)->get('/settings/users/'.$user->uuid.'/edit')
            ->assertOk()
            ->assertSeeLivewire(UsersEdit::class);

        $edit = Livewire::actingAs($user)->test(UsersEdit::class, ['user' => $user]);
        $this->assertSame($user->uuid, $edit->get('user')->uuid);
        $this->assertSame($user->id, $edit->get('user')->id);
    }
}
